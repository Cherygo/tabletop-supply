<?php

namespace Tests\Feature;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\ProductVariant;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Tests\TestCase;

class CartConcurrencyTest extends TestCase
{
    use DatabaseMigrations;

    public function test_simultaneous_additions_combine_without_lost_updates_or_duplicate_lines(): void
    {
        // Separate committed PostgreSQL connections exercise the parent-cart lock.
        $cart = Cart::factory()->create();
        $variant = ProductVariant::factory()->create(['stock_quantity' => 10]);
        [$first, $firstPipes] = $this->writer($cart->id, $variant->id, true);
        $this->assertSame("locked\n", fgets($firstPipes[1]));
        [$second, $secondPipes] = $this->writer($cart->id, $variant->id, false);
        foreach ([[$first, $firstPipes], [$second, $secondPipes]] as [$process, $pipes]) {
            $output = stream_get_contents($pipes[1]);
            $errors = stream_get_contents($pipes[2]);
            fclose($pipes[1]);
            fclose($pipes[2]);
            $this->assertSame(0, proc_close($process), $errors);
            $this->assertStringContainsString('added', $output);
        }
        $this->assertSame(1, CartItem::where('cart_id', $cart->id)->count());
        $this->assertDatabaseHas('cart_items', ['cart_id' => $cart->id, 'product_variant_id' => $variant->id, 'quantity' => 2]);
        $this->assertSame(10, $variant->fresh()->stock_quantity);
    }

    private function writer(int $cartId, int $variantId, bool $holdLock): array
    {
        $process = proc_open([PHP_BINARY, base_path('tests/Support/cart-writer.php')], [['pipe', 'r'], ['pipe', 'w'], ['pipe', 'w']], $pipes, base_path());
        $this->assertIsResource($process);
        stream_set_timeout($pipes[1], 10);
        fwrite($pipes[0], json_encode(['connection' => config('database.connections.pgsql'), 'cart_id' => $cartId, 'variant_id' => $variantId, 'hold_lock' => $holdLock], JSON_THROW_ON_ERROR));
        fclose($pipes[0]);

        return [$process, $pipes];
    }
}
