<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('oid')->unique(); // RIL-...
            $table->json('items');
            $table->unsignedInteger('subtotal');
            $table->unsignedInteger('shipping');
            $table->unsignedInteger('discount');
            $table->unsignedInteger('total');
            $table->string('name');
            $table->string('phone');
            $table->string('email')->default('');
            $table->string('address');
            $table->string('city');
            $table->string('area')->default('');
            $table->string('payment')->default('cod');
            $table->string('transaction_id')->default('');
            $table->string('status')->default('Order Placed');
            $table->string('date')->default('');
            $table->json('tracking')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
