<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_variants', function (Blueprint $table): void {
            $table->unique(['id', 'product_id']);
        });
        Schema::create('kit_slots', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('component_product_id')->constrained('products')->restrictOnDelete();
            $table->string('name');
            $table->unsignedSmallInteger('quantity')->default(1);
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();
            $table->unique(['product_id', 'component_product_id']);
            $table->unique(['id', 'component_product_id']);
        });
        DB::statement('ALTER TABLE kit_slots ADD CONSTRAINT kit_slot_quantity_check CHECK (quantity BETWEEN 1 AND 99), ADD CONSTRAINT kit_slot_component_check CHECK (product_id <> component_product_id)');
        Schema::create('kit_slot_variants', function (Blueprint $table): void {
            $table->unsignedBigInteger('kit_slot_id');
            $table->unsignedBigInteger('product_variant_id');
            $table->unsignedBigInteger('component_product_id');
            $table->primary(['kit_slot_id', 'product_variant_id']);
            $table->foreign(['kit_slot_id', 'component_product_id'])->references(['id', 'component_product_id'])->on('kit_slots')->cascadeOnDelete();
            $table->foreign(['product_variant_id', 'component_product_id'])->references(['id', 'product_id'])->on('product_variants')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kit_slot_variants');
        Schema::dropIfExists('kit_slots');
        Schema::table('product_variants', function (Blueprint $table): void {
            $table->dropUnique(['id', 'product_id']);
        });
    }
};
