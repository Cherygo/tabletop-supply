<?php

namespace Tests\Feature;

use App\Filament\Resources\ProductImages\Pages\ListProductImages;
use App\Jobs\ProcessProductImage;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\User;
use App\Support\ProductData;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use RuntimeException;
use Tests\TestCase;

class ImageProcessingTest extends TestCase
{
    use RefreshDatabase;

    private function upload(int $width = 1200, int $height = 800): ProductImage
    {
        Queue::fake();
        Storage::fake('public');
        $path = UploadedFile::fake()->image('demo.png', $width, $height)->store('products', 'public');

        return ProductImage::create(['product_id' => Product::factory()->create()->id, 'path' => $path, 'small_path' => $path, 'disk' => 'public', 'alt' => 'Demo image', 'position' => 0]);
    }

    public function test_uploaded_images_generate_responsive_webp_and_keep_the_original(): void
    {
        $image = $this->upload();
        Queue::assertPushed(ProcessProductImage::class, fn ($job) => $job->afterCommit === true);
        $job = new ProcessProductImage($image->id, $image->processing_version);
        $job->handle();
        $image->refresh();
        $this->assertSame('ready', $image->processing_status);
        $this->assertSame([960, 640], [$image->width, $image->height]);
        $large = getimagesizefromstring(Storage::disk('public')->get($image->path));
        $small = getimagesizefromstring(Storage::disk('public')->get($image->small_path));
        $this->assertSame([960, 640, 'image/webp'], [$large[0], $large[1], $large['mime']]);
        $this->assertSame([480, 320], [$small[0], $small[1]]);
        Storage::disk('public')->assertExists($image->source_path);
        $this->assertStringContainsString('480w', ProductData::image($image)['srcset']);
        $paths = Storage::disk('public')->allFiles();
        $job->handle();
        $this->assertSame($paths, Storage::disk('public')->allFiles());
    }

    public function test_small_originals_are_not_upscaled_and_old_jobs_cannot_overwrite_replacements(): void
    {
        $image = $this->upload(160, 100);
        $oldJob = new ProcessProductImage($image->id, $image->processing_version);
        $newPath = UploadedFile::fake()->image('replacement.png', 320, 240)->store('products', 'public');
        $image->update(['source_path' => $newPath, 'path' => $newPath, 'small_path' => $newPath]);
        $oldJob->handle();
        $this->assertSame($newPath, $image->fresh()->path);
        (new ProcessProductImage($image->id, $image->processing_version))->handle();
        $this->assertSame(320, $image->fresh()->width);
        $this->assertNull(ProductData::image($image->fresh())['srcset']);
    }

    public function test_missing_source_is_visible_as_failed_and_can_be_repaired_and_retried(): void
    {
        $image = $this->upload();
        $bytes = Storage::disk('public')->get($image->source_path);
        Storage::disk('public')->delete($image->source_path);
        $job = new ProcessProductImage($image->id, $image->processing_version);
        try {
            $job->handle();
            $this->fail('A missing source must fail.');
        } catch (RuntimeException) {
            $this->assertSame('failed', $image->fresh()->processing_status);
        }
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs(User::factory()->create(['is_admin' => true]));
        Livewire::test(ListProductImages::class)->assertSee('failed')->callTableAction('retryOptimization', $image);
        $this->assertSame('pending', $image->fresh()->processing_status);
        Storage::disk('public')->put($image->source_path, $bytes);
        $job->handle();
        $this->assertSame('ready', $image->fresh()->processing_status);
    }

    public function test_byte_and_dimension_limits_fail_before_replacing_the_original(): void
    {
        foreach (['bytes', 'dimensions'] as $limit) {
            $image = $limit === 'dimensions' ? $this->upload(8001, 1) : $this->upload(10, 10);
            if ($limit === 'bytes') {
                Storage::disk('public')->put($image->source_path, str_repeat('x', 4194305));
            }
            try {
                (new ProcessProductImage($image->id, $image->processing_version))->handle();
                $this->fail('Oversized originals must fail processing.');
            } catch (RuntimeException) {
                $this->assertSame('failed', $image->fresh()->processing_status);
                $this->assertSame($image->source_path, $image->fresh()->path);
            }
        }
    }

    public function test_invalid_image_contents_do_not_replace_existing_paths(): void
    {
        $image = $this->upload();
        Storage::disk('public')->put($image->source_path, 'not an image');
        $original = $image->path;
        $this->expectException(RuntimeException::class);
        try {
            (new ProcessProductImage($image->id, $image->processing_version))->handle();
        } finally {
            $this->assertSame($original, $image->fresh()->path);
        }
    }
}
