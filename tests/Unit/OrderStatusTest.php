<?php

namespace Tests\Unit;

use App\Enums\OrderStatus;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Aturan alur status pesanan: transisi yang boleh dilakukan penjual,
 * status akhir, dan penahanan stok.
 */
class OrderStatusTest extends TestCase
{
    /**
     * @return array<string, array{OrderStatus, list<OrderStatus>}>
     */
    public static function sellerTransitionProvider(): array
    {
        return [
            'pending' => [OrderStatus::Pending, [OrderStatus::Processing, OrderStatus::Cancelled]],
            'processing' => [OrderStatus::Processing, [OrderStatus::Shipped, OrderStatus::Cancelled]],
            'shipped' => [OrderStatus::Shipped, [OrderStatus::Completed]],
            'completed' => [OrderStatus::Completed, []],
            'cancelled' => [OrderStatus::Cancelled, []],
        ];
    }

    /**
     * @param  list<OrderStatus>  $expected
     */
    #[DataProvider('sellerTransitionProvider')]
    public function test_seller_transitions_follow_the_order_flow(OrderStatus $from, array $expected): void
    {
        $this->assertSame($expected, $from->sellerTransitions());
    }

    public function test_seller_cannot_cancel_an_order_that_has_been_shipped(): void
    {
        $this->assertNotContains(OrderStatus::Cancelled, OrderStatus::Shipped->sellerTransitions());
    }

    public function test_only_completed_and_cancelled_are_final(): void
    {
        $final = array_values(array_filter(OrderStatus::cases(), fn (OrderStatus $s) => $s->isFinal()));

        $this->assertSame([OrderStatus::Completed, OrderStatus::Cancelled], $final);
    }

    public function test_every_status_except_cancelled_holds_stock(): void
    {
        foreach (OrderStatus::cases() as $status) {
            $this->assertSame($status !== OrderStatus::Cancelled, $status->holdsStock(), $status->value);
        }
    }

    public function test_every_status_has_an_indonesian_label(): void
    {
        foreach (OrderStatus::cases() as $status) {
            $this->assertNotSame('', $status->label());
        }
    }
}
