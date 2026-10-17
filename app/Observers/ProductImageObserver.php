<?php

namespace App\Observers;

use App\Jobs\ProcessProductImage;
use App\Models\ProductImage;
use Illuminate\Support\Str;

class ProductImageObserver
{
    public function saving(ProductImage $image): void
    {
        if (! $image->exists && $image->disk === 'public' && ! $image->source_path) {
            $image->source_path = $image->path;
        }
        if ($image->isDirty('source_path') && $image->source_path) {
            $image->processing_version = (string) Str::uuid();
            $image->processing_status = 'pending';
            $image->processing_error = null;
        }
    }

    public function saved(ProductImage $image): void
    {
        if ($image->processing_status === 'pending' && ($image->wasRecentlyCreated || $image->wasChanged('processing_version'))) {
            ProcessProductImage::dispatch($image->id, $image->processing_version)->afterCommit();
        }
    }
}
