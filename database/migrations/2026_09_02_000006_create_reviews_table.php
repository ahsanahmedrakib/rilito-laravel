<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->string('rid')->unique(); // review id
            $table->string('product_id');
            $table->string('product_name')->default('');
            $table->string('author');
            $table->unsignedTinyInteger('rating');
            $table->string('title')->default('');
            $table->text('body')->default('');
            $table->string('date')->default('');
            $table->boolean('verified')->default(false);
            $table->string('status')->default('pending'); // pending | approved | rejected
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reviews');
    }
};
