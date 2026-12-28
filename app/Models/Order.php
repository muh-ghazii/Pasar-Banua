<?php

namespace App\Models;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Support\PaymentMethods;
use Carbon\CarbonImmutable;
use Database\Factories\OrderFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $number
 * @property int $user_id
 * @property int $umkm_profile_id
 * @property OrderStatus $status
 * @property string $recipient_name
 * @property string $phone
 * @property string $address_line
 * @property string|null $city
 * @property string|null $postal_code
 * @property string|null $notes
 * @property string $payment_method
 * @property PaymentStatus|null $payment_status
 * @property string|null $payment_channel
 * @property string|null $payment_redirect_url
 * @property CarbonImmutable|null $payment_expires_at
 * @property CarbonImmutable|null $paid_at
 * @property int $subtotal
 * @property int $shipping_fee
 * @property int $total
 * @property string|null $tracking_note
 * @property string|null $cancel_reason
 * @property CarbonImmutable|null $processed_at
 * @property CarbonImmutable|null $shipped_at
 * @property CarbonImmutable|null $completed_at
 * @property CarbonImmutable|null $cancelled_at
 * @property bool $is_demo
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read int|null $items_count
 */
class Order extends Model
{
    /** @use HasFactory<OrderFactory> */
    use HasFactory;

    protected $fillable = [
        'number', 'user_id', 'umkm_profile_id', 'status', 'recipient_name', 'phone', 'address_line',
        'city', 'postal_code', 'notes', 'payment_method', 'payment_status', 'payment_channel',
        'payment_redirect_url', 'payment_expires_at', 'paid_at', 'subtotal', 'shipping_fee', 'total',
        'tracking_note', 'cancel_reason', 'processed_at', 'shipped_at', 'completed_at',
        'cancelled_at', 'is_demo',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'payment_status' => PaymentStatus::class,
            'payment_expires_at' => 'datetime',
            'paid_at' => 'datetime',
            'subtotal' => 'integer',
            'shipping_fee' => 'integer',
            'total' => 'integer',
            'processed_at' => 'datetime',
            'shipped_at' => 'datetime',
            'completed_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'is_demo' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<UmkmProfile, $this>
     */
    public function umkm(): BelongsTo
    {
        return $this->belongsTo(UmkmProfile::class, 'umkm_profile_id');
    }

    /**
     * @return HasMany<OrderItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * Pesanan yang tidak sedang menunggu pembayaran online.
     *
     * @param  Builder<Order>  $query
     * @return Builder<Order>
     */
    public function scopePaymentCleared(Builder $query): Builder
    {
        return $query->where(fn (Builder $q) => $q->whereNull('orders.payment_status')
            ->orWhere('orders.payment_status', '!=', PaymentStatus::Unpaid->value));
    }

    /** Menunggu pembayaran online; penjual belum boleh memprosesnya. */
    public function awaitsPayment(): bool
    {
        return $this->payment_status === PaymentStatus::Unpaid && ! $this->status->isFinal();
    }

    /** Transfer langsung ke penjual yang belum dikonfirmasi penjual. */
    public function awaitsTransfer(): bool
    {
        return $this->payment_method === PaymentMethods::TRANSFER && $this->status === OrderStatus::Pending;
    }

    /**
     * Rekening tujuan transfer. Hanya untuk pembeli pesanan ini, dan hanya
     * selama transfernya masih ditunggu.
     *
     * @return array{bank_name: string|null, account_number: string|null, account_holder: string|null, is_demo: bool}|null
     */
    public function transferAccountFor(User $viewer): ?array
    {
        $umkm = $this->umkm;

        if ($viewer->id !== $this->user_id || ! $this->awaitsTransfer() || ! $umkm?->hasBankAccount()) {
            return null;
        }

        return [
            'bank_name' => $umkm->bank_name,
            'account_number' => $umkm->bank_account_number,
            'account_holder' => $umkm->bank_account_holder,
            'is_demo' => $umkm->is_demo,
        ];
    }

    /** Sudah dibayar tetapi batal; dana dikembalikan manual oleh admin. */
    public function needsRefund(): bool
    {
        return $this->payment_status === PaymentStatus::Paid && $this->status === OrderStatus::Cancelled;
    }

    public function getRouteKeyName(): string
    {
        return 'number';
    }
}
