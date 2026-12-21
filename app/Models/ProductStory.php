<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $product_id
 * @property string $title
 * @property string $body
 * @property string|null $process_note
 * @property string|null $material_note
 * @property string|null $cultural_note
 * @property bool $is_verified
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
class ProductStory extends Model
{
    protected $fillable = [
        'product_id', 'title', 'body', 'process_note', 'material_note', 'cultural_note', 'is_verified',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['is_verified' => 'boolean'];
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
