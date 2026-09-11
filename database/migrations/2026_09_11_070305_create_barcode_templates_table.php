<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('barcode_templates', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('type')->default('barcode');
            $table->integer('width')->default(200);
            $table->integer('height')->default(100);
            $table->string('font_size')->default('12');
            $table->boolean('show_name')->default(true);
            $table->boolean('show_price')->default(true);
            $table->boolean('show_sku')->default(true);
            $table->boolean('show_barcode')->default(true);
            $table->text('custom_css')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('barcode_templates');
    }
};
