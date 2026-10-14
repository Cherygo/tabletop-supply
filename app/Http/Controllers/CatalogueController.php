<?php

namespace App\Http\Controllers;

use App\Http\Requests\CatalogueRequest;
use App\Models\Category;
use App\Queries\CatalogueQuery;
use App\Support\ProductData;
use Inertia\Inertia;
use Inertia\Response;

class CatalogueController extends Controller
{
    public function __invoke(CatalogueRequest $request, CatalogueQuery $catalogue): Response
    {
        $filters = $request->filters();
        $products = $catalogue->build($filters)->paginate(8)
            ->appends(array_filter($filters, fn ($value) => $value !== ''))
            ->through(fn ($product) => ProductData::card($product));

        return Inertia::render('Catalogue', [
            'products' => $products,
            'filters' => $filters,
            'categories' => Category::query()->orderBy('sort_order')->get(['name', 'slug']),
        ]);
    }
}
