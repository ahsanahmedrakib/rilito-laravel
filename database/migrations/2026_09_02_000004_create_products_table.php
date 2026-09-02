<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->string('pid')->unique(); // e.g. p-001
            $table->string('slug')->unique();
            $table->string('sku')->unique();
            $table->string('name');
            $table->string('category');
            $table->unsignedInteger('price');
            $table->unsignedInteger('sale_price')->nullable();
            $table->json('images');
            $table->text('description');
            $table->json('details');
            $table->json('sizes');
            $table->json('colors');
            $table->json('size_stock');
            $table->string('size_guide_image')->default('');
            $table->json('tags');
            $table->float('rating')->default(0);
            $table->unsignedInteger('review_count')->default(0);
            $table->unsignedInteger('stock')->default(0);
            $table->boolean('is_best_seller')->default(false);
            $table->boolean('is_new')->default(false);
            $table->boolean('featured')->default(false);
            $table->boolean('deleted')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
