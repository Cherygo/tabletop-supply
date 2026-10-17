<?php

namespace App\Http\Controllers;

use App\Http\Requests\SubscribeRestockRequest;
use App\Models\ProductVariant;
use App\Models\RestockSubscription;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class RestockSubscriptionController extends Controller
{
    public function show(ProductVariant $variant): RedirectResponse
    {
        abort_unless($variant->is_active && $variant->product->is_published, 404);

        return to_route('products.show', ['product' => $variant->product, 'variant' => $variant->id]);
    }

    public function store(SubscribeRestockRequest $request, ProductVariant $variant): RedirectResponse
    {
        DB::transaction(function () use ($request, $variant): void {
            $variant = ProductVariant::whereKey($variant->id)->lockForUpdate()->firstOrFail();
            abort_unless($variant->is_active && $variant->product->is_published, 404);
            if ($variant->stock_quantity > 0) {
                throw ValidationException::withMessages(['restock' => 'This option is already in stock. You can add it to your cart.']);
            }
            $subscription = RestockSubscription::firstOrCreate(['user_id' => $request->user()->id, 'product_variant_id' => $variant->id], ['cycle' => (string) Str::uuid()]);
            if (! $subscription->isActive()) {
                $subscription->update(['cycle' => (string) Str::uuid(), 'cancelled_at' => null, 'notified_at' => null]);
            }
        }, 3);

        return back()->with('toast', ['id' => (string) Str::uuid(), 'message' => 'We’ll email you when this option is in stock again.']);
    }

    public function destroy(Request $request, ProductVariant $variant): RedirectResponse
    {
        DB::transaction(function () use ($request, $variant): void {
            ProductVariant::whereKey($variant->id)->lockForUpdate()->firstOrFail();
            RestockSubscription::where('user_id', $request->user()->id)->where('product_variant_id', $variant->id)->update(['cancelled_at' => now()]);
        });

        return back()->with('toast', ['id' => (string) Str::uuid(), 'message' => 'Restock notification cancelled.']);
    }

    public function unsubscribe(Request $request, RestockSubscription $subscription): Response
    {
        abort_unless(is_string($request->query('cycle')) && hash_equals($subscription->cycle, $request->query('cycle')), 403);

        return Inertia::render('RestockUnsubscribe', [
            'active' => $subscription->isActive(),
            'cancelUrl' => $request->fullUrl(),
            'productUrl' => route('products.show', ['product' => $subscription->variant->product, 'variant' => $subscription->product_variant_id], absolute: false),
        ]);
    }

    public function cancelSigned(Request $request, RestockSubscription $subscription): RedirectResponse
    {
        DB::transaction(function () use ($request, $subscription): void {
            ProductVariant::whereKey($subscription->product_variant_id)->lockForUpdate()->firstOrFail();
            $subscription = RestockSubscription::whereKey($subscription->id)->lockForUpdate()->firstOrFail();
            abort_unless(is_string($request->query('cycle')) && hash_equals($subscription->cycle, $request->query('cycle')), 403);
            $subscription->update(['cancelled_at' => now()]);
        });

        return back()->with('toast', ['id' => (string) Str::uuid(), 'message' => 'Restock notification cancelled.']);
    }
}
