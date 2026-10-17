<?php

namespace App\Jobs;

use App\Models\ProductImage;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class ProcessProductImage implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 60;

    public function __construct(public int $imageId, public string $version)
    {
        $this->afterCommit();
    }

    public function backoff(): array
    {
        return [10, 60, 180];
    }

    public function handle(): void
    {
        try {
            DB::transaction(function (): void {
                $image = ProductImage::whereKey($this->imageId)->lockForUpdate()->first();
                if (! $image || $image->processing_version !== $this->version || $image->processing_status === 'ready') {
                    return;
                }
                $image->update(['processing_status' => 'processing', 'processing_error' => null]);
                $disk = Storage::disk($image->disk);
                if (! $image->source_path || ! $disk->exists($image->source_path) || $disk->size($image->source_path) > 4194304) {
                    throw new RuntimeException('The original image is missing or exceeds 4 MB.');
                }
                $bytes = $disk->get($image->source_path);
                $size = @getimagesizefromstring($bytes);
                if (! $size || ! in_array($size['mime'], ['image/jpeg', 'image/png', 'image/webp']) || $size[0] * $size[1] > 16000000 || max($size[0], $size[1]) > 8000) {
                    throw new RuntimeException('Use a JPEG, PNG or WebP up to 16 megapixels and 8000 pixels per side.');
                }
                $source = @imagecreatefromstring($bytes);
                if (! $source) {
                    throw new RuntimeException('The original image could not be decoded.');
                }
                try {
                    // Honor phone-camera orientation before creating derivatives.
                    if ($size['mime'] === 'image/jpeg' && function_exists('exif_read_data')) {
                        $stream = fopen('php://temp', 'w+b');
                        fwrite($stream, $bytes);
                        rewind($stream);
                        $orientation = (int) (@exif_read_data($stream)['Orientation'] ?? 1);
                        fclose($stream);
                        if (in_array($orientation, [2, 4, 5, 7])) {
                            imageflip($source, IMG_FLIP_HORIZONTAL);
                        }
                        $angle = match ($orientation) {
                            3, 4 => 180, 5, 6 => -90, 7, 8 => 90, default => 0
                        };
                        if ($angle) {
                            $rotated = imagerotate($source, $angle, 0);
                            if ($rotated === false) {
                                throw new RuntimeException('Image rotation failed.');
                            }
                            imagedestroy($source);
                            $source = $rotated;
                        }
                    }
                    $width = imagesx($source);
                    $height = imagesy($source);
                    $paths = [];
                    foreach ([480, 960] as $target) {
                        $scaledWidth = min($target, $width);
                        $scaledHeight = max(1, (int) round($height * $scaledWidth / $width));
                        $scaled = imagescale($source, $scaledWidth, $scaledHeight, IMG_BICUBIC_FIXED);
                        if ($scaled === false) {
                            throw new RuntimeException('Image resizing failed.');
                        }
                        try {
                            imagealphablending($scaled, false);
                            imagesavealpha($scaled, true);
                            ob_start();
                            try {
                                $encoded = imagewebp($scaled, null, 82);
                                $output = ob_get_contents();
                            } finally {
                                ob_end_clean();
                            }
                            $key = 'products/derived/'.$image->id.'/'.$this->version.'-'.$target.'.webp';
                            if (! $encoded || ! $output || ! $disk->put($key, $output)) {
                                throw new RuntimeException('The optimized image could not be stored.');
                            }
                            $paths[$target] = $key;
                        } finally {
                            imagedestroy($scaled);
                        }
                    }
                    $largeWidth = min(960, $width);
                    $image->update(['path' => $paths[960], 'small_path' => $paths[480], 'width' => $largeWidth, 'height' => max(1, (int) round($height * $largeWidth / $width)), 'small_width' => min(480, $width), 'processing_status' => 'ready', 'processing_error' => null]);
                } finally {
                    imagedestroy($source);
                }
            }, 3);
        } catch (Throwable $error) {
            $this->failed($error);
            throw $error;
        }
    }

    public function failed(?Throwable $error): void
    {
        ProductImage::whereKey($this->imageId)->where('processing_version', $this->version)->where('processing_status', '!=', 'ready')->update(['processing_status' => 'failed', 'processing_error' => 'Optimization failed. Check the source file and worker log, then retry.']);
    }
}
