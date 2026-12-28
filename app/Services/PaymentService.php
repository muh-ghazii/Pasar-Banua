<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\Role;
use App\Exceptions\PaymentGatewayException;
use App\Models\Order;
use App\Models\User;
use App\Notifications\AppNotification;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Alur pembayaran pesanan lewat Midtrans. Status lunas selalu diambil dari
 * Midtrans oleh server, tidak pernah dari browser pembeli.
 */
class PaymentService
{
    public function __construct(
        private readonly MidtransClient $midtrans,
        private readonly OrderService $orders,
    ) {}

    /**
     * Alamat halaman pembayaran untuk pesanan yang belum dibayar.
     */
    public function checkoutUrl(Order $order): string
    {
        if ($order->payment_redirect_url) {
            return $order->payment_redirect_url;
        }

        $minutes = (int) max(1, floor(now()->diffInMinutes($order->payment_expires_at ?? now())));
        $user = $order->user;

        $url = $this->midtrans->createSnapUrl([
            'transaction_details' => ['order_id' => $order->number, 'gross_amount' => $order->total],
            'customer_details' => [
                'first_name' => $order->recipient_name,
                'email' => $user->email,
                'phone' => $order->phone,
            ],
            'expiry' => [
                'start_time' => now()->setTimezone('Asia/Jakarta')->format('Y-m-d H:i:s O'),
                'duration' => $minutes,
                'unit' => 'minutes',
            ],
            'callbacks' => ['finish' => route('account.orders.show', $order)],
        ]);

        $order->update(['payment_redirect_url' => $url]);

        return $url;
    }

    /**
     * Samakan status dengan Midtrans saat halaman dibuka. Dibatasi sekali per
     * beberapa detik, dan gangguan Midtrans tidak menggagalkan halaman.
     */
    public function refresh(Order $order, bool $force = false): Order
    {
        if (! $order->awaitsPayment()) {
            return $order;
        }

        if (! $force && ! Cache::add("payment-refresh:{$order->id}", true, 8)) {
            return $order;
        }

        try {
            return $this->sync($order);
        } catch (PaymentGatewayException $e) {
            report($e);

            return $order;
        }
    }

    /**
     * Ambil status resmi dari Midtrans lalu terapkan ke pesanan.
     */
    public function sync(Order $order): Order
    {
        $remote = $this->midtrans->status($order->number);

        if ($remote === null) {
            return $order->awaitsPayment() && $order->payment_expires_at?->isPast()
                ? $this->apply($order, PaymentStatus::Expired)
                : $order;
        }

        $status = PaymentStatus::fromMidtrans((string) $remote['transaction_status'], $remote['fraud_status'] ?? null);

        if ($status === null) {
            return $order;
        }

        if ($status === PaymentStatus::Paid && (int) round((float) ($remote['gross_amount'] ?? 0)) !== $order->total) {
            throw new PaymentGatewayException("Nominal pembayaran {$order->number} tidak sama dengan total pesanan.");
        }

        return $this->apply($order, $status, $remote['payment_type'] ?? null);
    }

    private function apply(Order $order, PaymentStatus $status, ?string $channel = null): Order
    {
        $changed = DB::transaction(function () use ($order, $status, $channel): bool {
            $locked = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();
            $current = $locked->payment_status;

            $allowed = match ($status) {
                // Uang yang masuk selalu dicatat, juga bila pesanan terlanjur batal.
                PaymentStatus::Paid => ! in_array($current, [PaymentStatus::Paid, PaymentStatus::Refunded], true),
                PaymentStatus::Refunded => $current !== PaymentStatus::Refunded,
                default => $current === PaymentStatus::Unpaid,
            };

            if (! $allowed) {
                return false;
            }

            $locked->payment_status = $status;
            $locked->payment_channel = $channel ?? $locked->payment_channel;

            if ($status === PaymentStatus::Paid) {
                $locked->paid_at = now();
            }

            $locked->save();

            if (in_array($status, [PaymentStatus::Expired, PaymentStatus::Cancelled], true) && ! $locked->status->isFinal()) {
                $this->orders->transition($locked, OrderStatus::Cancelled, $status === PaymentStatus::Expired
                    ? 'Batas waktu pembayaran terlewati.'
                    : 'Pembayaran dibatalkan atau gagal.');
            }

            return true;
        });

        $order->refresh();

        if ($changed && $status === PaymentStatus::Paid) {
            $order->needsRefund() ? $this->notifyRefundNeeded($order) : $this->notifyPaid($order);
        }

        return $order;
    }

    private function notifyPaid(Order $order): void
    {
        $order->user->notify(new AppNotification(
            'Pembayaran diterima',
            "Pembayaran pesanan {$order->number} sudah kami terima.",
            "/akun/pesanan/{$order->number}",
            'success',
        ));

        $this->orders->notifySeller($order);
    }

    public function notifyRefundNeeded(Order $order): void
    {
        User::query()->where('role', Role::Admin)->get()->each->notify(new AppNotification(
            'Perlu pengembalian dana',
            "Pesanan {$order->number} batal padahal sudah dibayar. Kembalikan dana pembeli lewat dashboard Midtrans.",
            "/admin/pesanan/{$order->number}",
            'warning',
        ));
    }
}
