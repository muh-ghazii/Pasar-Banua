<?php

namespace Tests\Feature\Shop;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MidtransPaymentTest extends TestCase
{
    use RefreshDatabase;

    private const KEY = 'kunci-uji';

    private const SNAP_URL = 'https://app.sandbox.midtrans.com/snap/v4/redirection/abc';

    /** @var array<string, mixed>|null */
    private ?array $remote = null;

    private int $snapStatus = 201;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.midtrans.server_key' => self::KEY]);

        Http::preventStrayRequests();
        Http::fake([
            'app.sandbox.midtrans.com/*' => fn () => $this->snapStatus === 201
                ? Http::response(['token' => 'abc', 'redirect_url' => self::SNAP_URL], 201)
                : Http::response(['error_messages' => ['gagal']], $this->snapStatus),
            'api.sandbox.midtrans.com/*/status' => fn () => $this->remote
                ? Http::response($this->remote)
                : Http::response(['status_code' => '404', 'status_message' => "Transaction doesn't exist."]),
            'api.sandbox.midtrans.com/*/cancel' => Http::response(['status_code' => '200']),
        ]);
    }

    private function checkout(int $shops = 1): User
    {
        $user = User::factory()->create();

        foreach (range(1, $shops) as $ignored) {
            $product = Product::factory()->create(['price' => 25000, 'stock' => 5]);
            $this->actingAs($user)->post('/keranjang', ['product_id' => $product->id, 'quantity' => 2]);
        }

        return $user;
    }

    /**
     * @return array<string, string>
     */
    private function payload(string $method = 'midtrans'): array
    {
        return [
            'recipient_name' => 'Siti Rahmah',
            'phone' => '081234567890',
            'address_line' => 'Jl. Lambung Mangkurat No. 12, Kertak Baru',
            'city' => 'Banjarmasin',
            'payment_method' => $method,
        ];
    }

    private function placedOrder(): Order
    {
        $this->actingAs($this->checkout())->post('/checkout', $this->payload());

        return Order::sole();
    }

    private function remoteStatus(Order $order, string $status, array $extra = []): void
    {
        $this->remote = [
            'status_code' => '200',
            'order_id' => $order->number,
            'transaction_status' => $status,
            'fraud_status' => 'accept',
            'payment_type' => 'qris',
            'gross_amount' => $order->total.'.00',
            ...$extra,
        ];
    }

    private function notify(Order $order, ?string $signature = null)
    {
        $gross = $order->total.'.00';

        return $this->postJson('/pembayaran/midtrans/notifikasi', [
            'order_id' => $order->number,
            'status_code' => '200',
            'gross_amount' => $gross,
            'transaction_status' => 'settlement',
            'signature_key' => $signature ?? hash('sha512', $order->number.'200'.$gross.self::KEY),
        ]);
    }

    public function test_checkout_redirects_to_midtrans_and_holds_seller_notification(): void
    {
        $user = $this->checkout();

        $this->actingAs($user)->post('/checkout', $this->payload())->assertRedirect(self::SNAP_URL);

        $order = Order::sole();
        $this->assertSame(PaymentStatus::Unpaid, $order->payment_status);
        $this->assertSame(0, $order->umkm->user->notifications()->count());

        Http::assertSent(fn (Request $r) => str_contains($r->url(), '/snap/v1/transactions')
            && $r['transaction_details'] === ['order_id' => $order->number, 'gross_amount' => $order->total]
            && $r->hasHeader('Authorization', 'Basic '.base64_encode(self::KEY.':')));
    }

    public function test_without_server_key_midtrans_is_not_offered(): void
    {
        config(['services.midtrans.server_key' => null]);
        $user = $this->checkout();

        $this->actingAs($user)->get('/checkout')
            ->assertInertia(fn ($page) => $page->where('paymentMethods.0.value', 'transfer_demo'));
        $this->actingAs($user)->post('/checkout', $this->payload())->assertSessionHasErrors('payment_method');
    }

    public function test_cod_order_skips_gateway(): void
    {
        $this->actingAs($this->checkout())->post('/checkout', $this->payload('cod_demo'))->assertRedirect('/checkout/selesai');

        $order = Order::sole();
        $this->assertNull($order->payment_status);
        $this->assertSame(1, $order->umkm->user->notifications()->count());
        Http::assertNothingSent();
    }

    public function test_orders_from_several_umkm_are_paid_one_by_one(): void
    {
        $user = $this->checkout(2);

        $this->actingAs($user)->post('/checkout', $this->payload())->assertRedirect('/checkout/selesai');
        $this->actingAs($user)->get('/checkout/selesai')
            ->assertInertia(fn ($page) => $page->has('orders', 2)->where('orders.0.awaits_payment', true));

        $order = Order::firstOrFail();
        $this->actingAs($user)->post("/akun/pesanan/{$order->number}/bayar")->assertRedirect(self::SNAP_URL);
    }

    public function test_order_is_kept_when_midtrans_is_down_and_can_be_paid_later(): void
    {
        $this->snapStatus = 500;
        $order = $this->placedOrder();
        $this->assertNull($order->payment_redirect_url);

        $this->snapStatus = 201;
        $this->actingAs($order->user)->post("/akun/pesanan/{$order->number}/bayar")->assertRedirect(self::SNAP_URL);
    }

    public function test_signed_notification_marks_order_paid_once(): void
    {
        $order = $this->placedOrder();
        $this->remoteStatus($order, 'settlement');

        $this->notify($order)->assertOk();
        $this->notify($order)->assertOk();

        $order->refresh();
        $this->assertSame(PaymentStatus::Paid, $order->payment_status);
        $this->assertSame('qris', $order->payment_channel);
        $this->assertNotNull($order->paid_at);
        $this->assertSame(OrderStatus::Pending, $order->status);
        $this->assertSame(1, $order->umkm->user->notifications()->count());
    }

    public function test_forged_notification_is_rejected(): void
    {
        $order = $this->placedOrder();
        $this->remoteStatus($order, 'settlement');

        $this->notify($order, 'palsu')->assertForbidden();
        $this->assertSame(PaymentStatus::Unpaid, $order->fresh()->payment_status);
    }

    public function test_notification_body_alone_cannot_mark_order_paid(): void
    {
        $order = $this->placedOrder();
        $this->remoteStatus($order, 'pending');

        $this->notify($order)->assertOk();
        $this->assertSame(PaymentStatus::Unpaid, $order->fresh()->payment_status);
    }

    public function test_amount_mismatch_and_challenged_card_are_not_accepted(): void
    {
        $order = $this->placedOrder();

        $this->remoteStatus($order, 'settlement', ['gross_amount' => '1.00']);
        $this->notify($order)->assertServerError();
        $this->assertSame(PaymentStatus::Unpaid, $order->fresh()->payment_status);

        $this->remoteStatus($order, 'capture', ['fraud_status' => 'challenge']);
        $this->notify($order)->assertOk();
        $this->assertSame(PaymentStatus::Unpaid, $order->fresh()->payment_status);
    }

    public function test_opening_order_page_picks_up_payment_without_notification(): void
    {
        $order = $this->placedOrder();
        $this->remoteStatus($order, 'settlement');

        $this->actingAs($order->user)->get("/akun/pesanan/{$order->number}")
            ->assertInertia(fn ($page) => $page->where('order.payment_status', 'paid')->where('order.can.cancel', false));
    }

    public function test_seller_cannot_process_until_paid(): void
    {
        $order = $this->placedOrder();
        $seller = $order->umkm->user;

        $this->actingAs($seller)->post("/seller/pesanan/{$order->number}/status", ['status' => 'processing'])->assertForbidden();

        $this->remoteStatus($order, 'settlement');
        $this->notify($order)->assertOk();

        $this->actingAs($seller)->post("/seller/pesanan/{$order->number}/status", ['status' => 'processing'])->assertSessionHasNoErrors();
        $this->assertSame(OrderStatus::Processing, $order->fresh()->status);
    }

    public function test_expired_payment_cancels_order_and_restores_stock(): void
    {
        $order = $this->placedOrder();
        $this->remoteStatus($order, 'expire');
        $this->notify($order)->assertOk();

        $order->refresh();
        $this->assertSame(PaymentStatus::Expired, $order->payment_status);
        $this->assertSame(OrderStatus::Cancelled, $order->status);
        $this->assertSame(5, Product::sole()->stock);
    }

    public function test_sync_command_expires_orders_that_never_reached_midtrans(): void
    {
        $order = $this->placedOrder();

        $this->artisan('payments:sync')->assertSuccessful();
        $this->assertSame(OrderStatus::Pending, $order->fresh()->status);

        $this->travel(25)->hours();
        $this->artisan('payments:sync')->assertSuccessful();
        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
    }

    public function test_buyer_cancels_unpaid_order_and_late_payment_is_flagged_for_refund(): void
    {
        $admin = User::factory()->admin()->create();
        $order = $this->placedOrder();

        $this->actingAs($order->user)->post("/akun/pesanan/{$order->number}/batal")->assertRedirect();
        $this->assertSame(PaymentStatus::Cancelled, $order->fresh()->payment_status);
        Http::assertSent(fn (Request $r) => str_ends_with($r->url(), "/v2/{$order->number}/cancel"));

        $this->remoteStatus($order, 'settlement');
        $this->notify($order)->assertOk();

        $order->refresh();
        $this->assertTrue($order->needsRefund());
        $this->assertSame(OrderStatus::Cancelled, $order->status);
        $this->assertSame(1, $admin->notifications()->count());
        $this->assertSame(0, $order->umkm->user->notifications()->count());
    }

    public function test_only_the_buyer_can_open_the_payment_page(): void
    {
        $order = $this->placedOrder();

        $this->actingAs(User::factory()->create())->post("/akun/pesanan/{$order->number}/bayar")->assertForbidden();
        $this->actingAs($order->umkm->user)->post("/akun/pesanan/{$order->number}/bayar")->assertForbidden();
    }

    public function test_bank_account_is_never_sent_to_buyers(): void
    {
        $order = $this->placedOrder();
        $number = $order->umkm->bank_account_number;

        foreach (["/akun/pesanan/{$order->number}", "/umkm/{$order->umkm->slug}", '/umkm'] as $path) {
            $this->assertStringNotContainsString($number, $this->actingAs($order->user)->get($path)->assertOk()->getContent());
        }

        $this->actingAs(User::factory()->admin()->create())->get("/admin/pesanan/{$order->number}")
            ->assertInertia(fn ($page) => $page->where('payout.account_number', $number));
    }
}
