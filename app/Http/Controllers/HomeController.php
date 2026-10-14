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

        return Inertia::render('Welcome', [
            'products' => $products->map(fn ($product) => ProductData::card($product)),
            'kitProducts' => $catalogue->build()->whereIn('products.slug', ['aether-dice-set', 'walnut-dice-tray', 'lunar-playmat'])
                ->get()->map(fn ($product) => ProductData::card($product)),
        ]);
    }
}
