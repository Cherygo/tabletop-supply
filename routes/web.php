<?php

use App\Http\Controllers\CatalogueController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ProductController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::get('/accessories', CatalogueController::class)->name('catalogue.index');
Route::get('/products/{product:slug}', ProductController::class)->name('products.show');
