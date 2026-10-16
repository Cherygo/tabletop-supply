<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->constrained()->restrictOnDelete();
            $table->foreignId('product_variant_id')->constrained()->restrictOnDelete();
            $table->string('product_name');
            $table->string('variant_name');
            $table->string('sku');
            $table->jsonb('options');
            $table->string('image_path')->nullable();
            $table->bigInteger('unit_price_minor');
            $table->integer('quantity');
            $table->bigInteger('total_minor');
            $table->timestamps();
            $table->unique(['order_id', 'product_variant_id']);
        });
        DB::statement('ALTER TABLE order_items ADD CONSTRAINT order_items_valid_amount CHECK (quantity BETWEEN 1 AND 99 AND unit_price_minor >= 0 AND total_minor = quantity * unit_price_minor)');
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION protect_commerce_record() RETURNS trigger AS $$
            BEGIN
                RAISE EXCEPTION 'Commerce records are immutable';
            END;
            $$ LANGUAGE plpgsql;
            CREATE TRIGGER order_items_snapshot BEFORE UPDATE ON order_items FOR EACH ROW EXECUTE FUNCTION protect_commerce_record();
            SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
        DB::statement('DROP FUNCTION IF EXISTS protect_commerce_record()');
    }
};
