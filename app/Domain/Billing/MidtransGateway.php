<?php

namespace App\Domain\Billing;

use App\Models\OnlineOrder;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;

/** Midtrans Snap: pelanggan membayar di halaman Midtrans, kita hanya membuat transaksi dan membaca statusnya. */
class MidtransGateway
{
    public function enabled(): bool
    {
        return (string) config('services.midtrans.server_key') !== '';
    }

    /** @return string alamat halaman pembayaran Midtrans */
    public function createPayment(OnlineOrder $order, string $name, string $phone, string $finishUrl): string
    {
        return $this->http()->post($this->host('app').'/snap/v1/transactions', [
            'transaction_details' => ['order_id' => $order->id, 'gross_amount' => $order->amount],
            'customer_details' => ['first_name' => $name, 'phone' => $phone],
            'expiry' => ['unit' => 'hours', 'duration' => (int) config('booking.hold_hours')],
            'callbacks' => ['finish' => $finishUrl],
        ])->throw()->json('redirect_url');
    }

    /** @return array<string, mixed>|null null bila Midtrans tidak bisa dihubungi */
    public function status(string $orderId): ?array
    {
        $response = rescue(fn () => $this->http()->get($this->host('api')."/v2/{$orderId}/status"), report: false);
        $body = $response?->json();

        if (! is_array($body)) {
            return null;
        }

        // 404: pelanggan belum memilih cara bayar, jadi transaksinya belum ada di Midtrans.
        if (($body['status_code'] ?? null) === '404') {
            return ['transaction_status' => 'not_found'];
        }

        return isset($body['transaction_status']) ? $body : null;
    }

    /** @param array<string, mixed> $payload notifikasi Midtrans */
    public function validSignature(array $payload): bool
    {
        $expected = hash('sha512', $payload['order_id'].$payload['status_code'].$payload['gross_amount'].config('services.midtrans.server_key'));

        return $this->enabled() && hash_equals($expected, (string) $payload['signature_key']);
    }

    private function http(): PendingRequest
    {
        return Http::withBasicAuth((string) config('services.midtrans.server_key'), '')->acceptJson()->timeout(15);
    }

    private function host(string $sub): string
    {
        return 'https://'.$sub.(config('services.midtrans.production') ? '' : '.sandbox').'.midtrans.com';
    }
}
