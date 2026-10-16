<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_images', function (Blueprint $table): void {
            $table->string('disk')->default('catalogue');
        });
        Schema::table('order_items', function (Blueprint $table): void {
            $table->string('image_disk')->default('catalogue');
        });
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table): void {
            $table->dropColumn('image_disk');
        });
        Schema::table('product_images', function (Blueprint $table): void {
            $table->dropColumn('disk');
        });
    }
};
