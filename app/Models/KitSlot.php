<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable(['component_product_id', 'name', 'quantity', 'position'])]
class KitSlot extends Model
{
    protected function casts(): array
    {
        return ['quantity' => 'integer'];
    }

    public function component(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'component_product_id');
    }

    public function variants(): BelongsToMany
    {
        return $this->belongsToMany(ProductVariant::class, 'kit_slot_variants')->withPivot('component_product_id')->orderBy('position')->orderBy('product_variants.id');
    }
}
