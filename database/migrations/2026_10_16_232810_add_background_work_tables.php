<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('restock_subscriptions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_variant_id')->constrained()->cascadeOnDelete();
            $table->uuid('cycle')->unique();
            $table->timestampTz('cancelled_at')->nullable();
            $table->timestampTz('notified_at')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'product_variant_id']);
            $table->index(['product_variant_id', 'cancelled_at', 'notified_at']);
        });
        Schema::create('mail_deliveries', function (Blueprint $table): void {
            $table->id();
            $table->string('key')->unique();
            $table->string('kind');
            $table->foreignId('order_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('restock_subscription_id')->nullable()->constrained()->cascadeOnDelete();
            $table->uuid('subscription_cycle')->nullable();
            $table->string('status')->default('pending')->index();
            $table->unsignedInteger('attempts')->default(0);
            $table->timestampTz('attempted_at')->nullable();
            $table->timestampTz('sent_at')->nullable();
            $table->string('last_error', 1000)->nullable();
            $table->timestamps();
        });
        DB::statement("ALTER TABLE mail_deliveries ADD CONSTRAINT mail_delivery_valid_status CHECK (status IN ('pending', 'sending', 'sent', 'failed', 'uncertain', 'cancelled')), ADD CONSTRAINT mail_delivery_valid_source CHECK ((kind = 'order' AND order_id IS NOT NULL AND restock_subscription_id IS NULL AND subscription_cycle IS NULL) OR (kind = 'restock' AND order_id IS NULL AND restock_subscription_id IS NOT NULL AND subscription_cycle IS NOT NULL))");
        Schema::table('product_images', function (Blueprint $table): void {
            $table->string('source_path')->nullable();
            $table->uuid('processing_version')->nullable();
            $table->string('processing_status')->default('ready')->index();
            $table->string('processing_error', 1000)->nullable();
            $table->integer('width')->default(960);
            $table->integer('height')->default(960);
            $table->integer('small_width')->default(480);
        });
        DB::statement("ALTER TABLE product_images ADD CONSTRAINT images_valid_processing_status CHECK (processing_status IN ('pending', 'processing', 'ready', 'failed')), ADD CONSTRAINT images_valid_dimensions CHECK (width > 0 AND height > 0 AND small_width > 0)");
    }

    public function down(): void
    {
        Schema::table('product_images', function (Blueprint $table): void {
            $table->dropColumn(['source_path', 'processing_version', 'processing_status', 'processing_error', 'width', 'height', 'small_width']);
        });
        Schema::dropIfExists('mail_deliveries');
        Schema::dropIfExists('restock_subscriptions');
    }
};
