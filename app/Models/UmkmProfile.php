<?php

namespace App\Models;

use App\Enums\UmkmStatus;
use App\Support\Media;
use Carbon\CarbonImmutable;
use Database\Factories\UmkmProfileFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $user_id
 * @property string $name
 * @property string $slug
 * @property string|null $tagline
 * @property string|null $description
 * @property string|null $story
 * @property string $city
 * @property string|null $address
 * @property string|null $phone
 * @property string|null $whatsapp
 * @property string|null $instagram
 * @property string|null $bank_name
 * @property string|null $bank_account_number
 * @property string|null $bank_account_holder
 * @property string|null $logo_path
 * @property string|null $cover_path
 * @property UmkmStatus $status
 * @property CarbonImmutable|null $verified_at
 * @property string|null $rejection_reason
 * @property bool $is_demo
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read int|null $products_count
 * @property-read int|null $orders_count
 */
class UmkmProfile extends Model
{
    /** @use HasFactory<UmkmProfileFactory> */
    use HasFactory;

    protected $fillable = [
        'user_id', 'name', 'slug', 'tagline', 'description', 'story', 'city', 'address',
        'phone', 'whatsapp', 'instagram', 'bank_name', 'bank_account_number',
        'bank_account_holder', 'logo_path', 'cover_path', 'status',
        'verified_at', 'rejection_reason', 'is_demo',
    ];

    /** @var list<string> */
    protected $hidden = ['bank_name', 'bank_account_number', 'bank_account_holder'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => UmkmStatus::class,
            'verified_at' => 'datetime',
            'bank_account_number' => 'encrypted',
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
     * @return HasMany<Product, $this>
     */
    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    /**
     * @return HasMany<Order, $this>
     */
    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    /**
     * @param  Builder<UmkmProfile>  $query
     * @return Builder<UmkmProfile>
     */
    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('status', UmkmStatus::Approved);
    }

    public function isApproved(): bool
    {
        return $this->status === UmkmStatus::Approved;
    }

    /** Rekening pencairan wajib lengkap sebelum UMKM menambah produk atau diverifikasi. */
    public function hasBankAccount(): bool
    {
        return filled($this->bank_name)
            && filled($this->attributes['bank_account_number'] ?? null)
            && filled($this->bank_account_holder);
    }

    public function logoUrl(): ?string
    {
        return Media::url($this->logo_path);
    }

    public function coverUrl(): ?string
    {
        return Media::url($this->cover_path);
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
