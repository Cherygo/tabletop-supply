<?php

namespace App\Http\Controllers;

use App\Queries\CatalogueQuery;
use App\Support\ProductData;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function __invoke(CatalogueQuery $catalogue): Response
    {
        $products = $catalogue->build()->where('products.is_featured', true)->limit(4)->get();
        $moreProducts = $catalogue->build()->where('products.is_featured', false)->whereDoesntHave('kitSlots')->limit(6)->get();
        $kit = $catalogue->build()->where('products.slug', 'game-night-kit')->first();

        return Inertia::render('Welcome', [
            'products' => $products->map(fn ($product) => ProductData::card($product)),
            'moreProducts' => $moreProducts->map(fn ($product) => ProductData::card($product)),
            'kit' => $kit ? ProductData::card($kit) : null,
            'kitUrl' => route('products.show', ['product' => 'game-night-kit'], absolute: false),
        ]);
    }
}
