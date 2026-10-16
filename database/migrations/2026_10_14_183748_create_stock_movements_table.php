<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_movements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->constrained()->restrictOnDelete();
            $table->foreignId('product_variant_id')->constrained()->restrictOnDelete();
            $table->string('reason');
            $table->integer('quantity_delta');
            $table->integer('stock_before');
            $table->integer('stock_after');
            $table->timestamps();
            $table->unique(['order_id', 'product_variant_id', 'reason']);
        });
        DB::statement("ALTER TABLE stock_movements ADD CONSTRAINT stock_movements_balance CHECK (stock_before >= 0 AND stock_after >= 0 AND stock_after = stock_before + quantity_delta), ADD CONSTRAINT stock_movements_direction CHECK ((reason = 'checkout' AND quantity_delta < 0) OR (reason = 'cancellation' AND quantity_delta > 0))");
        DB::statement('CREATE TRIGGER stock_movements_snapshot BEFORE UPDATE ON stock_movements FOR EACH ROW EXECUTE FUNCTION protect_commerce_record()');
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
    }
};
