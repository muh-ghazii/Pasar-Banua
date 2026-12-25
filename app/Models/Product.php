<?php

namespace App\Models;

use App\Enums\ProductStatus;
use App\Enums\UmkmStatus;
use Carbon\CarbonImmutable;
use Database\Factories\ProductFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property int $umkm_profile_id
 * @property int $category_id
 * @property string $name
 * @property string $slug
 * @property string|null $summary
 * @property string|null $description
 * @property int $price
 * @property int $stock
 * @property int|null $weight_gram
 * @property ProductStatus $status
 * @property bool $is_active
 * @property bool $is_featured
 * @property string|null $rejection_reason
 * @property int $sold_count
 * @property bool $is_demo
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property CarbonImmutable|null $deleted_at
 * @property-read float|string|null $reviews_avg_rating
 * @property-read int|null $reviews_count
 */
class Product extends Model
{
    /** @use HasFactory<ProductFactory> */
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'umkm_profile_id', 'category_id', 'name', 'slug', 'summary', 'description', 'price',
        'stock', 'weight_gram', 'status', 'is_active', 'is_featured', 'rejection_reason',
        'sold_count', 'is_demo',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => ProductStatus::class,
            'price' => 'integer',
            'stock' => 'integer',
            'is_active' => 'boolean',
            'is_featured' => 'boolean',
            'is_demo' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<UmkmProfile, $this>
     */
    public function umkm(): BelongsTo
    {
        return $this->belongsTo(UmkmProfile::class, 'umkm_profile_id');
    }

    /**
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * @return HasMany<ProductImage, $this>
     */
    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * @return HasOne<ProductStory, $this>
     */
    public function story(): HasOne
    {
        return $this->hasOne(ProductStory::class);
    }

    /**
     * @return HasMany<ProductReview, $this>
     */
    public function reviews(): HasMany
    {
        return $this->hasMany(ProductReview::class);
    }

    /**
     * @return HasMany<OrderItem, $this>
     */
    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * @return HasMany<Wishlist, $this>
     */
    public function wishlists(): HasMany
    {
        return $this->hasMany(Wishlist::class);
    }

    /**
     * Produk yang tampil ke publik: disetujui admin, aktif, dan UMKM terverifikasi.
     *
     * @param  Builder<Product>  $query
     * @return Builder<Product>
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query
            ->where('products.status', ProductStatus::Approved)
            ->where('products.is_active', true)
            ->whereHas('umkm', fn (Builder $q) => $q->where('status', UmkmStatus::Approved));
    }

    /**
     * Eager load + agregat yang dibutuhkan kartu produk (mencegah N+1).
     *
     * @param  Builder<Product>  $query
     * @return Builder<Product>
     */
    public function scopeWithCardData(Builder $query): Builder
    {
        return $query
            ->with(['images', 'category:id,name,slug,icon', 'umkm:id,name,slug,city,status'])
            ->withAvg('reviews', 'rating')
            ->withCount('reviews');
    }

    public function isPublished(): bool
    {
        return $this->status === ProductStatus::Approved
            && $this->is_active
            && $this->umkm?->status === UmkmStatus::Approved;
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }
}
