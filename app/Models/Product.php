<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['category_id', 'name', 'slug', 'description', 'specifications', 'is_published', 'is_featured', 'sort_order'])]
class Product extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'specifications' => 'array',
            'is_published' => 'boolean',
            'is_featured' => 'boolean',
            'price_minor' => 'integer',
            'in_stock' => 'boolean',
            'variant_count' => 'integer',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function variants(): HasMany
    {
        return $this->hasMany(ProductVariant::class)->orderBy('position')->orderBy('id');
    }

    public function kitSlots(): HasMany
    {
        return $this->hasMany(KitSlot::class)->orderBy('position')->orderBy('id');
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('position')->orderBy('id');
    }

    public function scopePublished(Builder $query): void
    {
        $query->where('is_published', true)
            ->whereHas('variants', fn (Builder $variants) => $variants->where('is_active', true));
    }
}
