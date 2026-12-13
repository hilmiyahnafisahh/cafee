<?php

namespace App\Livewire;

use App\Models\Order;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.shop')]
#[Title('Pesanan Saya')]
class MyOrders extends Component
{
    use WithPagination;

    public function render()
    {
        return view('livewire.my-orders', [
            'orders' => Order::query()->where('user_id', auth()->id())->with('items', 'payment')->latest()->paginate(10),
        ]);
    }
}
