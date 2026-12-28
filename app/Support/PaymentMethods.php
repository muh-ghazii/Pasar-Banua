<?php

namespace App\Support;

use App\Services\MidtransClient;

class PaymentMethods
{
    public const MIDTRANS = 'midtrans';

    /** Transfer langsung ke rekening penjual, dikonfirmasi manual oleh penjual. */
    public const TRANSFER = 'transfer_demo';

    public const LABELS = [
        self::MIDTRANS => 'Bayar online (Midtrans)',
        self::TRANSFER => 'Transfer ke rekening penjual',
        'cod_demo' => 'Bayar di tempat / COD',
    ];

    /**
     * Metode yang ditawarkan saat checkout. Transfer langsung ke penjual menjadi
     * cadangan selama kunci Midtrans belum diisi.
     *
     * @return array<int, string>
     */
    public static function available(): array
    {
        return [
            app(MidtransClient::class)->isConfigured() ? self::MIDTRANS : self::TRANSFER,
            'cod_demo',
        ];
    }

    public static function label(string $method): string
    {
        return self::LABELS[$method] ?? $method;
    }
}
