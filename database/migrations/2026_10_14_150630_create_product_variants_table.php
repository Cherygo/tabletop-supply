<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_variants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('sku')->unique();
            $table->string('name');
            $table->jsonb('options')->default('{}');
            $table->integer('price_minor');
            $table->integer('stock_quantity')->default(0);
            $table->boolean('is_active')->default(true);
            $table->integer('position')->default(0);
            $table->timestamps();
            $table->unique(['product_id', 'name']);
            $table->index(['product_id', 'is_active', 'price_minor']);
        });
        DB::statement('ALTER TABLE product_variants ADD CONSTRAINT variants_price_nonnegative CHECK (price_minor >= 0)');
        DB::statement('ALTER TABLE product_variants ADD CONSTRAINT variants_stock_nonnegative CHECK (stock_quantity >= 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('product_variants');
    }
};
