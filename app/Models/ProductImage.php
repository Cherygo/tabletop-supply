<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['product_id', 'path', 'small_path', 'alt', 'position', 'disk', 'source_path', 'processing_version', 'processing_status', 'processing_error', 'width', 'height', 'small_width'])]
class ProductImage extends Model
{
    use HasFactory;

    protected $attributes = ['processing_status' => 'ready', 'width' => 960, 'height' => 960, 'small_width' => 480];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }
}
