<?php

namespace App\Actions;

use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AdjustInventory
{
    public function execute(User $actor, ProductVariant $variant, int $delta, string $note, string $key): StockMovement
    {
        Gate::forUser($actor)->authorize('adjustStock', $variant);
        $note = trim($note);
        if ($delta === 0 || abs($delta) > 1000000 || $note === '' || mb_strlen($note) > 1000 || ! Str::isUuid($key)) {
            throw ValidationException::withMessages(['delta' => 'Enter a non-zero adjustment between -1,000,000 and 1,000,000, a reason, and a valid adjustment key.']);
        }

        return DB::transaction(function () use ($actor, $variant, $delta, $note, $key): StockMovement {
            $variant = ProductVariant::whereKey($variant->id)->lockForUpdate()->firstOrFail();
            $existing = StockMovement::where('adjustment_key', $key)->first();
            if ($existing) {
                if ($existing->actor_id !== $actor->id || $existing->product_variant_id !== $variant->id || $existing->quantity_delta !== $delta || $existing->note !== $note) {
                    throw ValidationException::withMessages(['delta' => 'This adjustment key was already used for a different change. Reopen the adjustment and try again.']);
                }

                return $existing;
            }
            $before = $variant->stock_quantity;
            $after = $before + $delta;
            if ($after < 0 || $after > 2147483647) {
                throw ValidationException::withMessages(['delta' => 'This adjustment would make stock invalid. Current stock is '.$before.'.']);
            }
            $variant->update(['stock_quantity' => $after]);

            return StockMovement::create(['product_variant_id' => $variant->id, 'reason' => 'adjustment', 'quantity_delta' => $delta, 'stock_before' => $before, 'stock_after' => $after, 'actor_id' => $actor->id, 'note' => $note, 'adjustment_key' => $key]);
        }, 3);
    }
}
