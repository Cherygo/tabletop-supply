<?php

namespace App\Http\Controllers;

use App\Actions\AddKitToCart;
use App\Http\Requests\AddKitRequest;
use App\Models\Product;
use App\Services\CartManager;
use Illuminate\Http\RedirectResponse;

class KitCartController extends Controller
{
    public function __invoke(AddKitRequest $request, Product $product, CartManager $carts, AddKitToCart $add): RedirectResponse
    {
        abort_unless($product->is_published && $product->kitSlots()->exists(), 404);
        $add->execute($carts->current($request, true), $product, $request->validated('selections'));

        return back()->with('status', 'Kit items added to your cart.');
    }
}
