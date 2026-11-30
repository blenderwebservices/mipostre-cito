<?php

namespace App\Models;

use App\Services\RagService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Product extends Model
{
    protected $fillable = [
        'category_id',
        'name',
        'slug',
        'description',
        'base_price',
        'image_path',
        'badge',
        'is_favorite',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'base_price' => 'decimal:2',
            'is_favorite' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::updated(function (self $product): void {
            if ($product->wasChanged('base_price')) {
                $oldBase = (float) $product->getOriginal('base_price');
                $newBase = (float) $product->base_price;

                $baseVariation = $product->variations()
                    ->where('price', $oldBase)
                    ->orderBy('id')
                    ->first()
                    ?? $product->variations()->orderBy('price')->first();

                if ($baseVariation && (float) $baseVariation->price !== $newBase) {
                    $baseVariation->updateQuietly(['price' => $newBase]);
                }
            }

            $product->syncRagChunk();
        });

        static::created(function (self $product): void {
            $product->syncRagChunk();
        });
    }

    public function syncRagChunk(): void
    {
        $content = $this->toRagDocument();
        $title = "Producto: {$this->name}";

        $chunk = KnowledgeChunk::updateOrCreate(
            [
                'source_type' => 'product',
                'source_id' => $this->id,
            ],
            [
                'title' => $title,
                'content' => $content,
                'metadata' => ['product_id' => $this->id],
                'is_active' => (bool) $this->is_active,
            ]
        );

        $chunk->updateQuietly([
            'embedding' => app(RagService::class)->generateEmbedding("{$title}\n{$content}"),
        ]);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function variations(): HasMany
    {
        return $this->hasMany(ProductVariation::class);
    }

    public function imageUrl(): ?string
    {
        if (blank($this->image_path)) {
            return null;
        }

        if (str_starts_with($this->image_path, 'http://') || str_starts_with($this->image_path, 'https://')) {
            return $this->image_path;
        }

        return Storage::disk('public')->url($this->image_path);
    }

    public function toRagDocument(): string
    {
        $catName = $this->category?->name ?? 'Postres Artesanales';
        $varsText = $this->variations()
            ->where('is_active', true)
            ->get()
            ->map(function (ProductVariation $v) {
                $stock = $v->stock_quantity > 0 ? "Disponible ({$v->stock_quantity} pzas)" : 'Agotado';
                $ret = $v->is_returnable_container ? ' [Envase retornable]' : '';
                return "  - {$v->name} (SKU: {$v->sku}): \${$v->price} MXN ({$stock}){$ret}";
            })
            ->implode("\n");

        return implode("\n", [
            "Producto ID: {$this->id} | Categoría: {$catName}",
            "Nombre: {$this->name}",
            "Descripción: {$this->description}",
            "Presentaciones y Precios:",
            $varsText ?: "  - Precio base: \${$this->base_price} MXN",
        ]);
    }
}
