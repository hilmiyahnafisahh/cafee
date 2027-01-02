<?php

namespace App\Services;

use App\Filament\Resources\PurchaseRequestResource;
use App\Filament\Staff\Resources\PurchaseRequestResource as StaffPurchaseRequestResource;
use App\Models\ActivityLog;
use App\Models\Expense;
use App\Models\PurchaseRequest;
use App\Models\User;
use Filament\Notifications\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PurchaseRequestService
{
    public function __construct(private StockService $stock) {}

    public function approve(PurchaseRequest $request, User $owner): PurchaseRequest
    {
        DB::transaction(function () use ($request, $owner) {
            $this->lockStatus($request);
            $this->guard($request, 'submitted', $owner);
            $request->update(['status' => 'approved', 'approver_id' => $owner->id, 'approved_at' => now()]);
        });
        ActivityLog::record('purchase_request.approved', $request);
        $this->notify($request->requester, 'Pengajuan '.$request->code.' disetujui', 'Silakan belanja, lalu input harga asli & foto nota.', 'success', $request);

        return $request;
    }

    /**
     * Owner adalah pemberi keputusan, jadi pengajuan yang dibuat owner sendiri
     * langsung berstatus disetujui (tetap tercatat & tetap wajib nota saat realisasi).
     */
    public function autoApproveIfOwner(PurchaseRequest $request): PurchaseRequest
    {
        $requester = $request->requester;

        if ($requester?->isOwner() && $request->status === 'submitted') {
            $request->update(['status' => 'approved', 'approver_id' => $requester->id, 'approved_at' => now()]);
            ActivityLog::record('purchase_request.auto_approved', $request);
        }

        return $request;
    }

    public function reject(PurchaseRequest $request, User $owner, string $reason): PurchaseRequest
    {
        if (trim($reason) === '') {
            throw ValidationException::withMessages(['reject_reason' => 'Alasan penolakan wajib diisi.']);
        }

        DB::transaction(function () use ($request, $owner, $reason) {
            $this->lockStatus($request);
            $this->guard($request, 'submitted', $owner);
            $request->update(['status' => 'rejected', 'approver_id' => $owner->id, 'reject_reason' => $reason]);
        });
        ActivityLog::record('purchase_request.rejected', $request, ['reason' => $reason]);
        $this->notify($request->requester, 'Pengajuan '.$request->code.' ditolak', $reason, 'danger', $request);

        return $request;
    }

    /**
     * Realisasi belanja: simpan harga riil + nota, tambah stok bahan, catat pengeluaran.
     *
     * @param  array<int, int>  $actualPrices  [item_id => harga satuan riil]
     */
    public function complete(PurchaseRequest $request, array $actualPrices, string $receiptPath): PurchaseRequest
    {
        if ($receiptPath === '') {
            throw ValidationException::withMessages(['receipt_image' => 'Nota pembelian wajib diunggah.']);
        }

        return DB::transaction(function () use ($request, $actualPrices, $receiptPath) {
            $this->lockStatus($request);
            if ($request->status !== 'approved') {
                throw ValidationException::withMessages(['status' => 'Hanya pengajuan yang sudah disetujui yang bisa diselesaikan.']);
            }

            $total = 0;

            foreach ($request->items()->with('ingredient')->get() as $item) {
                $price = (int) ($actualPrices[$item->id] ?? $item->est_price);
                $item->update(['actual_price' => $price]);
                $total += (int) round($price * (float) $item->qty);

                if ($item->ingredient) {
                    $this->stock->move($item->ingredient, 'in', (float) $item->qty, 'Pembelian '.$request->code, $request);
                    $item->ingredient->update(['last_price' => $price]);
                }
            }

            $request->update([
                'status' => 'completed',
                'total_actual' => $total,
                'receipt_image' => $receiptPath,
                'completed_at' => now(),
            ]);

            Expense::create([
                'category' => 'bahan_baku',
                'amount' => $total,
                'date' => now()->toDateString(),
                'description' => 'Pembelian '.$request->code,
                'reference_type' => $request->getMorphClass(),
                'reference_id' => $request->id,
                'user_id' => auth()->id(),
            ]);

            ActivityLog::record('purchase_request.completed', $request, ['total_actual' => $total]);

            return $request;
        });
    }

    /** Beri tahu owner saat ada pengajuan baru dari karyawan. */
    public function notifySubmitted(PurchaseRequest $request): void
    {
        if ($request->status !== 'submitted') {
            return;
        }
        foreach (User::query()->where('role', User::ROLE_OWNER)->where('is_active', true)->get() as $owner) {
            $this->notify($owner, 'Pengajuan baru '.$request->code, $request->requester->name.' · Rp '.number_format($request->total_estimate, 0, ',', '.'), 'warning', $request);
        }
    }

    private function notify(?User $user, string $title, string $body, string $status, PurchaseRequest $request): void
    {
        if (! $user) {
            return;
        }
        $url = $user->isOwner()
            ? PurchaseRequestResource::getUrl('view', ['record' => $request], false, 'admin')
            : StaffPurchaseRequestResource::getUrl('view', ['record' => $request], false, 'staff');

        Notification::make()->title($title)->body($body)->status($status)
            ->actions([Action::make('view')->label('Lihat')->button()->url($url)->markAsRead()])
            ->sendToDatabase($user);
    }

    /** Baca ulang status sambil dikunci, supaya klik ganda tidak menambah stok/pengeluaran dua kali. */
    private function lockStatus(PurchaseRequest $request): void
    {
        $request->status = PurchaseRequest::query()->lockForUpdate()->findOrFail($request->id)->status;
        $request->syncOriginalAttribute('status');
    }

    private function guard(PurchaseRequest $request, string $expected, User $owner): void
    {
        if (! $owner->isOwner()) {
            throw ValidationException::withMessages(['status' => 'Hanya owner yang bisa memproses pengajuan.']);
        }
        if ($request->requester_id === $owner->id) {
            throw ValidationException::withMessages(['status' => 'Tidak bisa memproses pengajuan milik sendiri.']);
        }
        if ($request->status !== $expected) {
            throw ValidationException::withMessages(['status' => 'Pengajuan ini sudah diproses.']);
        }
    }
}
