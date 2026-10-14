<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('carts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->unique()->constrained()->cascadeOnDelete();
            $table->string('guest_token', 64)->nullable()->unique();
            $table->timestamps();
        });
        DB::statement('ALTER TABLE carts ADD CONSTRAINT carts_exactly_one_owner CHECK ((user_id IS NULL) <> (guest_token IS NULL))');
    }

    public function down(): void
    {
        Schema::dropIfExists('carts');
    }
};
