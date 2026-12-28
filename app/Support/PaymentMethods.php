<?php

namespace App\Support;

use App\Services\MidtransClient;

class PaymentMethods
{
    public const MIDTRANS = 'midtrans';

    public const LABELS = [
        self::MIDTRANS => 'Bayar online (Midtrans)',
        'transfer_demo' => 'Transfer bank',
        'cod_demo' => 'Bayar di tempat / COD',
    ];

    /**
     * Metode yang ditawarkan saat checkout. Transfer simulasi hanya menjadi
     * cadangan selama kunci Midtrans belum diisi.
     *
     * @return array<int, string>
     */
    public static function available(): array
    {
        return [
            app(MidtransClient::class)->isConfigured() ? self::MIDTRANS : 'transfer_demo',
            'cod_demo',
        ];
    }

    public static function label(string $method): string
    {
        return self::LABELS[$method] ?? $method;
    }
}
