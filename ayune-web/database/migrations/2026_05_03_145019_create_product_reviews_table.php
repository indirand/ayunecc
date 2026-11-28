<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('ayune_orders')->cascadeOnDelete();
            $table->foreignId('order_item_id')->constrained('ayune_order_items_')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('ayune_products')->cascadeOnDelete();
            $table->foreignId('buyer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('seller_id')->constrained('users')->cascadeOnDelete();
            $table->tinyInteger('rating');          // 1–5 bintang
            $table->text('komentar')->nullable();
            $table->text('balasan_seller')->nullable();
            $table->timestamp('dibalas_at')->nullable();
            $table->timestamps();

            // Satu item order hanya bisa direview sekali
            $table->unique(['order_item_id', 'buyer_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_reviews');
    }
};
