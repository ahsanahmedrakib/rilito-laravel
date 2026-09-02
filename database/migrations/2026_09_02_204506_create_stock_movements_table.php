<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->enum('type', ['sale', 'restock', 'adjustment', 'cancellation'])->default('adjustment');
            $table->integer('quantity'); // positive = added, negative = removed
            $table->integer('before')->default(0);
            $table->integer('after')->default(0);
            $table->string('reference_type')->nullable(); // e.g. order
            $table->string('reference_id')->nullable(); // e.g. RIL-...
            $table->string('note')->default('');
            $table->timestamps();

            $table->index('product_id');
            $table->index('type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
    }
};
