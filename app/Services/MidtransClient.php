<?php

namespace App\Services;

use App\Exceptions\PaymentGatewayException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Pembungkus tipis HTTP API Midtrans (Snap + status transaksi).
 * Dokumentasi: https://docs.midtrans.com/docs/snap-snap-integration-guide
 */
class MidtransClient
{
    public function isConfigured(): bool
    {
        return $this->serverKey() !== '';
    }

    public function isProduction(): bool
    {
        return (bool) config('services.midtrans.is_production');
    }

    /**
     * Buat halaman pembayaran Snap dan kembalikan alamatnya.
     *
     * @param  array<string, mixed>  $payload
     */
    public function createSnapUrl(array $payload): string
    {
        $host = $this->isProduction() ? 'https://app.midtrans.com' : 'https://app.sandbox.midtrans.com';
        $request = $this->request();

        if ($url = config('services.midtrans.notification_url')) {
            // Mengganti alamat notifikasi di dashboard Midtrans untuk transaksi ini.
            $request = $request->withHeaders(['X-Override-Notification' => $url]);
        }

        $response = $this->send(fn () => $request->post("{$host}/snap/v1/transactions", $payload));
        $redirectUrl = $response->json('redirect_url');

        if (! $response->successful() || ! is_string($redirectUrl)) {
            throw $this->failure('Gagal membuat transaksi', $response);
        }

        return $redirectUrl;
    }

    /**
     * Status transaksi, atau null bila pembeli belum memilih cara bayar
     * (Midtrans belum mencatat transaksinya).
     *
     * @return array<string, mixed>|null
     */
    public function status(string $orderNumber): ?array
    {
        $response = $this->send(fn () => $this->request()->get($this->apiUrl($orderNumber, 'status')));

        // "Tidak ditemukan" dapat datang sebagai HTTP 404 atau di dalam isi respons.
        if ($response->status() === 404 || (string) $response->json('status_code') === '404') {
            return null;
        }

        if (! $response->successful() || ! is_string($response->json('transaction_status'))) {
            throw $this->failure('Gagal memeriksa status', $response);
        }

        return $response->json();
    }

    public function cancel(string $orderNumber): void
    {
        $this->send(fn () => $this->request()->post($this->apiUrl($orderNumber, 'cancel')));
    }

    public function isValidSignature(string $orderId, string $statusCode, string $grossAmount, string $signature): bool
    {
        return $this->isConfigured()
            && hash_equals(hash('sha512', $orderId.$statusCode.$grossAmount.$this->serverKey()), $signature);
    }

    private function serverKey(): string
    {
        return trim((string) config('services.midtrans.server_key'));
    }

    private function apiUrl(string $orderNumber, string $action): string
    {
        $host = $this->isProduction() ? 'https://api.midtrans.com' : 'https://api.sandbox.midtrans.com';

        return "{$host}/v2/".rawurlencode($orderNumber)."/{$action}";
    }

    private function request(): PendingRequest
    {
        return Http::withBasicAuth($this->serverKey(), '')
            ->acceptJson()
            ->asJson()
            ->connectTimeout(4)
            ->timeout(8);
    }

    /**
     * @param  callable(): Response  $call
     */
    private function send(callable $call): Response
    {
        try {
            return $call();
        } catch (ConnectionException $e) {
            throw new PaymentGatewayException('Midtrans tidak dapat dihubungi.', previous: $e);
        }
    }

    private function failure(string $context, Response $response): PaymentGatewayException
    {
        $detail = $response->json('error_messages') ?? $response->json('status_message') ?? '';

        return new PaymentGatewayException("{$context} (HTTP {$response->status()}): ".(is_array($detail) ? implode('; ', $detail) : $detail));
    }
}
