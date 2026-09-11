<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('flash_sale_products', function (Blueprint $table) {
            $table->foreignId('flash_sale_id');
            $table->foreignId('product_id');
            $table->integer('flash_sale_price');
            $table->integer('quantity')->default(0);
            $table->integer('sold')->default(0);
            $table->primary(['flash_sale_id', 'product_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('flash_sale_products');
    }
};
