<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wishlist_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_variant_id')->constrained()->restrictOnDelete();
            $table->timestamps();
            $table->unique(['user_id', 'product_variant_id']);
        });
        Schema::create('coupons', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 32)->unique();
            $table->unsignedSmallInteger('percentage');
            $table->bigInteger('minimum_subtotal_minor')->default(0);
            $table->timestampTz('expires_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        DB::statement("ALTER TABLE coupons ADD CONSTRAINT coupons_valid_rule CHECK (code ~ '^[A-Z0-9][A-Z0-9_-]{2,31}$' AND percentage BETWEEN 1 AND 100 AND minimum_subtotal_minor >= 0)");
        Schema::table('orders', function (Blueprint $table): void {
            $table->bigInteger('discount_minor')->default(0);
            $table->string('coupon_code', 32)->nullable();
            $table->unsignedSmallInteger('coupon_percentage')->nullable();
            $table->unique(['id', 'user_id']);
        });
        DB::statement('ALTER TABLE orders DROP CONSTRAINT orders_valid_totals');
        DB::statement("ALTER TABLE orders ADD CONSTRAINT orders_valid_totals CHECK (subtotal_minor >= 0 AND shipping_minor >= 0 AND discount_minor BETWEEN 0 AND subtotal_minor AND total_minor = subtotal_minor - discount_minor + shipping_minor), ADD CONSTRAINT orders_valid_coupon CHECK ((coupon_code IS NULL AND coupon_percentage IS NULL AND discount_minor = 0) OR (coupon_code IS NOT NULL AND coupon_percentage IS NOT NULL AND coupon_percentage BETWEEN 1 AND 100 AND coupon_code ~ '^[A-Z0-9][A-Z0-9_-]{2,31}$' AND discount_minor = (subtotal_minor * coupon_percentage + 50) / 100))");
        Schema::create('coupon_redemptions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('coupon_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('order_id')->unique();
            $table->bigInteger('discount_minor');
            $table->timestamps();
            $table->foreign(['order_id', 'user_id'])->references(['id', 'user_id'])->on('orders')->restrictOnDelete();
        });
        DB::unprepared(<<<'SQL'
            ALTER TABLE coupon_redemptions ADD CONSTRAINT redemptions_nonnegative_discount CHECK (discount_minor >= 0);
            CREATE OR REPLACE FUNCTION protect_coupon_redemption() RETURNS trigger AS $$
            BEGIN
                RAISE EXCEPTION 'Coupon redemptions are immutable';
            END;
            $$ LANGUAGE plpgsql;
            CREATE TRIGGER coupon_redemptions_immutable BEFORE UPDATE OR DELETE ON coupon_redemptions FOR EACH ROW EXECUTE FUNCTION protect_coupon_redemption();
            SQL);
    }

    public function down(): void
    {
        if (DB::table('orders')->whereNotNull('coupon_code')->exists() || DB::table('coupon_redemptions')->exists()) {
            throw new RuntimeException('Discounted order history cannot be represented by the previous schema. Roll forward or restore a compatible backup.');
        }
        Schema::dropIfExists('coupon_redemptions');
        DB::statement('DROP FUNCTION IF EXISTS protect_coupon_redemption()');
        DB::statement('ALTER TABLE orders DROP CONSTRAINT orders_valid_coupon, DROP CONSTRAINT orders_valid_totals');
        DB::statement('ALTER TABLE orders ADD CONSTRAINT orders_valid_totals CHECK (subtotal_minor >= 0 AND shipping_minor >= 0 AND total_minor = subtotal_minor + shipping_minor)');
        Schema::table('orders', function (Blueprint $table): void {
            $table->dropUnique(['id', 'user_id']);
            $table->dropColumn(['discount_minor', 'coupon_code', 'coupon_percentage']);
        });
        Schema::dropIfExists('coupons');
        Schema::dropIfExists('wishlist_items');
    }
};
