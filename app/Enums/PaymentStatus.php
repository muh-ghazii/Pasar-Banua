<?php

namespace App\Enums;

/**
 * Status pembayaran lewat payment gateway. Pesanan COD tidak memakainya.
 */
enum PaymentStatus: string
{
    case Unpaid = 'unpaid';
    case Paid = 'paid';
    case Expired = 'expired';
    case Cancelled = 'cancelled';
    case Refunded = 'refunded';

    public function label(): string
    {
        return match ($this) {
            self::Unpaid => 'Belum dibayar',
            self::Paid => 'Lunas',
            self::Expired => 'Pembayaran kedaluwarsa',
            self::Cancelled => 'Pembayaran batal',
            self::Refunded => 'Dana dikembalikan',
        };
    }

    /**
     * Terjemahkan status transaksi Midtrans. Null berarti belum ada perubahan:
     * `pending`, `deny` (pembeli masih dapat mencoba lagi di halaman yang sama),
     * dan kartu yang masih ditinjau (`fraud_status` = challenge).
     */
    public static function fromMidtrans(string $transactionStatus, ?string $fraudStatus): ?self
    {
        return match (strtolower($transactionStatus)) {
            'settlement', 'capture' => in_array($fraudStatus, [null, 'accept'], true) ? self::Paid : null,
            'expire' => self::Expired,
            'cancel', 'failure' => self::Cancelled,
            'refund' => self::Refunded,
            default => null,
        };
    }
}
