<?php

namespace App\Livewire;

use App\Models\Category;
use App\Models\Menu;
use App\Models\Order;
use App\Services\MidtransService;
use App\Services\OrderService;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.shop')]
#[Title('Pesan Online')]
class Shop extends Component
{
    /** Batas pesanan belum dibayar per akun, supaya antrean kasir tidak bisa dibanjiri. */
    private const MAX_PENDING = 5;

    public string $category = 'all';

    public string $search = '';

    /** @var array<int, array{qty:int, notes:string}> */
    public array $cart = [];

    public string $type = 'take_away';

    public string $table_no = '';

    public string $notes = '';

    public string $method = 'cash';

    public function mount(): void
    {
        $this->cart = session('cart', []);
        $this->pruneCart();

        // Tombol "+" / "pesan sekarang" di beranda membawa menu pilihan ke keranjang.
        if ($id = (int) request()->query('tambah')) {
            $this->add($id);
            // Buang ?tambah supaya muat ulang halaman tidak menambah lagi.
            $this->redirectRoute('shop');
        }
    }

    public function add(int $menuId): void
    {
        $menu = Menu::query()->where('is_available', true)->find($menuId);
        if (! $menu) {
            $this->dispatch('toast', message: 'Menu ini sedang habis.');

            return;
        }

        $this->cart[$menuId] ??= ['qty' => 0, 'notes' => ''];
        $this->cart[$menuId]['qty'] = min(50, $this->cart[$menuId]['qty'] + 1);
        $this->save();
        $this->dispatch('toast', message: $menu->name.' masuk keranjang');
    }

    public function resetFilters(): void
    {
        $this->reset('category', 'search');
    }

    public function decrement(int $menuId): void
    {
        if (! isset($this->cart[$menuId])) {
            return;
        }
        $this->cart[$menuId]['qty']--;
        if ($this->cart[$menuId]['qty'] <= 0) {
            unset($this->cart[$menuId]);
        }
        $this->save();
    }

    public function updatedCart(): void
    {
        // Isi keranjang dikirim dari browser, jadi bentuk dan jumlahnya dirapikan dulu.
        $this->cart = collect($this->cart)->filter(fn ($line) => is_array($line))->map(fn ($line) => [
            'qty' => max(1, min(50, (int) (is_scalar($line['qty'] ?? 1) ? $line['qty'] ?? 1 : 1))),
            'notes' => mb_substr(is_scalar($line['notes'] ?? '') ? (string) ($line['notes'] ?? '') : '', 0, 100),
        ])->all();
        $this->save();
    }

    public function checkout(OrderService $orders)
    {
        if (! auth()->check()) {
            session()->put('url.intended', route('shop'));
            session()->flash('status', 'Masuk atau daftar dulu ya, keranjangmu tetap tersimpan.');

            return $this->redirectRoute('login');
        }

        if (! auth()->user()->isCustomer()) {
            $this->addError('cart', 'Akun karyawan/owner tidak bisa memesan dari sini. Gunakan menu Kasir di panel.');

            return null;
        }

        $this->pruneCart();

        if (Order::query()->where('user_id', auth()->id())->where('status', 'pending')->count() >= self::MAX_PENDING) {
            $this->addError('cart', 'Kamu masih punya '.self::MAX_PENDING.' pesanan yang belum dibayar. Bayar atau batalkan dulu salah satunya.');

            return null;
        }

        $methods = MidtransService::enabled() ? 'cash,qris' : 'cash';
        $this->validate([
            'cart' => ['required', 'array', 'min:1'],
            'type' => ['required', 'in:dine_in,take_away'],
            'table_no' => ['required_if:type,dine_in', 'nullable', 'string', 'max:10'],
            'notes' => ['nullable', 'string', 'max:255'],
            'method' => ['required', 'in:'.$methods],
        ], [
            'cart.required' => 'Keranjang masih kosong.',
            'cart.min' => 'Keranjang masih kosong.',
            'table_no.required_if' => 'Isi nomor meja untuk makan di tempat.',
        ]);

        try {
            $order = $orders->place(
                auth()->user(),
                collect($this->cart)->map(fn ($l, $id) => ['menu_id' => $id, 'qty' => $l['qty'], 'notes' => $l['notes'] ?: null])->values()->all(),
                $this->type,
                $this->method,
                $this->table_no ?: null,
                $this->notes ?: null,
            );
        } catch (ValidationException $e) {
            $this->addError('cart', collect($e->errors())->flatten()->first());

            return null;
        }

        $this->cart = [];
        $this->save();

        return $this->redirectRoute('orders.show', ['order' => $order->code]);
    }

    private function pruneCart(): void
    {
        $available = Menu::query()->whereIn('id', array_keys($this->cart))->where('is_available', true)->pluck('id')->all();
        $this->cart = array_intersect_key($this->cart, array_flip($available));
        $this->save();
    }

    private function save(): void
    {
        session(['cart' => $this->cart]);
    }

    public function render()
    {
        $menus = Menu::query()->where('is_available', true)
            ->when($this->category !== 'all', fn ($q) => $q->where('category_id', $this->category))
            ->when($this->search !== '', fn ($q) => $q->where('name', 'like', '%'.$this->search.'%'))
            ->orderBy('name')->get();

        $cartMenus = Menu::query()->whereIn('id', array_keys($this->cart))->get()->keyBy('id');
        $total = collect($this->cart)->map(fn ($l, $id) => ($cartMenus[$id]->price ?? 0) * $l['qty'])->sum();

        return view('livewire.shop', [
            'categories' => Category::query()->orderBy('sort')->get(),
            'menus' => $menus->groupBy('category_id'),
            'cartMenus' => $cartMenus,
            'total' => $total,
            'count' => collect($this->cart)->sum('qty'),
            'qrisEnabled' => MidtransService::enabled(),
            'activeOrders' => auth()->user()?->isCustomer()
                ? Order::query()->where('user_id', auth()->id())->whereIn('status', ['pending', 'paid', 'processing', 'ready'])->count()
                : 0,
        ]);
    }
}
