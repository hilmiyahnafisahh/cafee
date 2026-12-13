<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Payment;
use App\Models\Setting;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Midtrans\Config;
use Midtrans\Snap;

class MidtransService
{
    public static function enabled(): bool
    {
        return filled(config('services.midtrans.server_key')) && filled(config('services.midtrans.client_key'));
    }

    private function configure(): void
    {
        Config::$serverKey = config('services.midtrans.server_key');
        Config::$isProduction = (bool) config('services.midtrans.is_production');
        Config::$isSanitized = true;
        Config::$is3ds = true;
    }

    public function snapToken(Order $order): string
    {
        $this->configure();
        $payment = $order->payment;
        $expiry = (int) Setting::get('payment_expiry_minutes', 15);

        return Snap::getSnapToken([
            'transaction_details' => ['order_id' => $payment->midtrans_order_id, 'gross_amount' => $order->total],
            'item_details' => $order->items->map(fn ($i) => [
                'id' => (string) $i->menu_id, 'price' => $i->price, 'quantity' => $i->qty, 'name' => mb_substr($i->menu_name, 0, 50),
            ])->all(),
            'customer_details' => ['first_name' => $order->customer_name, 'email' => $order->user?->email, 'phone' => $order->user?->phone],
            'enabled_payments' => ['other_qris', 'gopay', 'shopeepay', 'bca_va', 'bni_va', 'bri_va', 'permata_va'],
            'expiry' => ['unit' => 'minute', 'duration' => $expiry],
        ]);
    }

    /** Verifikasi signature lalu update status. Return false jika signature salah. */
    public function handleNotification(array $payload): bool
    {
        $expected = hash('sha512', ($payload['order_id'] ?? '').($payload['status_code'] ?? '').($payload['gross_amount'] ?? '').config('services.midtrans.server_key'));

        if (! hash_equals($expected, (string) ($payload['signature_key'] ?? ''))) {
            Log::warning('Midtrans: signature tidak valid', ['order_id' => $payload['order_id'] ?? null]);

            return false;
        }

        $payment = Payment::query()->where('midtrans_order_id', $payload['order_id'])->with('order')->first();
        if (! $payment) {
            return true; // order tidak dikenal: abaikan
        }

        $status = $payload['transaction_status'] ?? '';
        $fraud = $payload['fraud_status'] ?? 'accept';

        DB::transaction(function () use ($payment, $status, $fraud, $payload) {
            if (in_array($status, ['settlement', 'capture'], true) && $fraud === 'accept') {
                if ($payment->status !== 'paid' && (int) round((float) $payload['gross_amount']) === $payment->amount) {
                    $payment->update(['status' => 'paid', 'paid_at' => now(), 'method' => str_contains($payload['payment_type'] ?? '', 'bank') ? 'va' : 'qris']);
                    if ($payment->order->status === 'pending') {
                        app(OrderService::class)->transition($payment->order, 'paid');
                    }
                }
            } elseif (in_array($status, ['expire', 'cancel', 'deny'], true) && $payment->status === 'pending') {
                $payment->update(['status' => $status === 'expire' ? 'expired' : 'failed']);
                if ($payment->order->status === 'pending') {
                    app(OrderService::class)->transition($payment->order, 'cancelled');
                }
            }
        });

        return true;
    }
}
