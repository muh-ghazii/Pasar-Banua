<?php

namespace App\Console\Commands;

use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Services\PaymentService;
use Illuminate\Console\Command;

class SyncPayments extends Command
{
    protected $signature = 'payments:sync';

    protected $description = 'Samakan pesanan yang belum dibayar dengan Midtrans dan batalkan yang kedaluwarsa';

    public function handle(PaymentService $payments): int
    {
        $count = 0;

        Order::query()->where('payment_status', PaymentStatus::Unpaid)->chunkById(50, function ($orders) use ($payments, &$count): void {
            foreach ($orders as $order) {
                if (! $payments->refresh($order, force: true)->awaitsPayment()) {
                    $count++;
                }
            }
        });

        $this->info("{$count} pesanan diperbarui.");

        return self::SUCCESS;
    }
}
