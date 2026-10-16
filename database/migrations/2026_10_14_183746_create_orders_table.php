<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('number')->unique();
            $table->uuid('checkout_key');
            $table->string('status')->default('placed');
            $table->char('currency', 3);
            $table->bigInteger('subtotal_minor');
            $table->bigInteger('shipping_minor');
            $table->bigInteger('total_minor');
            $table->string('contact_email');
            $table->jsonb('address_snapshot');
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'checkout_key']);
            $table->index(['user_id', 'created_at']);
        });
        DB::statement("ALTER TABLE orders ADD CONSTRAINT orders_valid_totals CHECK (subtotal_minor >= 0 AND shipping_minor >= 0 AND total_minor = subtotal_minor + shipping_minor), ADD CONSTRAINT orders_valid_status CHECK (status IN ('placed', 'cancelled', 'fulfilled')), ADD CONSTRAINT orders_cancellation_date CHECK ((status = 'cancelled') = (cancelled_at IS NOT NULL))");
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE FUNCTION protect_order_snapshot() RETURNS trigger AS $$
            BEGIN
                IF (to_jsonb(NEW) - ARRAY['status', 'cancelled_at', 'updated_at']) IS DISTINCT FROM (to_jsonb(OLD) - ARRAY['status', 'cancelled_at', 'updated_at']) THEN
                    RAISE EXCEPTION 'Order snapshots are immutable';
                END IF;
                IF NEW.status IS DISTINCT FROM OLD.status AND NOT (OLD.status = 'placed' AND NEW.status IN ('cancelled', 'fulfilled')) THEN
                    RAISE EXCEPTION 'Invalid order transition';
                END IF;
                RETURN NEW;
            END;
            $$ LANGUAGE plpgsql;
            CREATE TRIGGER orders_snapshot BEFORE UPDATE ON orders FOR EACH ROW EXECUTE FUNCTION protect_order_snapshot();
            SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
        DB::statement('DROP FUNCTION IF EXISTS protect_order_snapshot()');
    }
};
