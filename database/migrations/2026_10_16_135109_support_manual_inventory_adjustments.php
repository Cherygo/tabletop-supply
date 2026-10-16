<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stock_movements', function (Blueprint $table): void {
            $table->unsignedBigInteger('order_id')->nullable()->change();
            $table->foreignId('actor_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->text('note')->nullable();
            $table->uuid('adjustment_key')->nullable()->unique();
        });
        DB::statement('ALTER TABLE stock_movements DROP CONSTRAINT stock_movements_direction');
        DB::statement("ALTER TABLE stock_movements ADD CONSTRAINT stock_movements_direction CHECK (((reason = 'checkout' AND quantity_delta < 0) OR (reason = 'cancellation' AND quantity_delta > 0)) AND order_id IS NOT NULL AND adjustment_key IS NULL OR (reason = 'adjustment' AND quantity_delta <> 0 AND order_id IS NULL AND actor_id IS NOT NULL AND note IS NOT NULL AND length(trim(note)) > 0 AND adjustment_key IS NOT NULL))");
    }

    public function down(): void
    {
        if (DB::table('stock_movements')->where('reason', 'adjustment')->exists()) {
            throw new RuntimeException('Manual inventory history cannot be represented by the previous schema. Restore a compatible backup or roll forward instead of discarding audit records.');
        }
        DB::statement('ALTER TABLE stock_movements DROP CONSTRAINT stock_movements_direction');
        DB::statement("ALTER TABLE stock_movements ADD CONSTRAINT stock_movements_direction CHECK ((reason = 'checkout' AND quantity_delta < 0) OR (reason = 'cancellation' AND quantity_delta > 0))");
        Schema::table('stock_movements', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('actor_id');
            $table->dropColumn(['note', 'adjustment_key']);
            $table->unsignedBigInteger('order_id')->nullable(false)->change();
        });
    }
};
