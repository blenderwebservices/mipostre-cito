<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductVariation extends Model
{
    protected $fillable = [
        'product_id',
        'sku',
        'name',
        'price',
        'original_price',
        'stock_quantity',
        'is_returnable_container',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'original_price' => 'decimal:2',
            'stock_quantity' => 'integer',
            'is_returnable_container' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        $syncProduct = function (self $variation): void {
            $product = $variation->product;
            if (! $product) {
                return;
            }

            $minPrice = $product->variations()
                ->where('is_active', true)
                ->min('price');

            if ($minPrice !== null && (float) $product->base_price !== (float) $minPrice) {
                $product->updateQuietly(['base_price' => $minPrice]);
            }

            $product->syncRagChunk();
        };

        static::saved($syncProduct);
        static::deleted($syncProduct);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }
}
