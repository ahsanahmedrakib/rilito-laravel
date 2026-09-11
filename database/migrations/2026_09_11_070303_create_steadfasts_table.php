<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('steadfasts', function (Blueprint $table) {
            $table->id();
            $table->string('order_id');
            $table->string('consignment_id')->nullable();
            $table->string('tracking_code')->nullable();
            $table->string('cod_amount')->default('0');
            $table->string('note')->nullable();
            $table->string('status')->default('pending');
            $table->string('status_by_courier')->nullable();
            $table->string('pickup_area')->nullable();
            $table->string('pickup_hub')->nullable();
            $table->string('delivery_area')->nullable();
            $table->string('delivery_hub')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('steadfasts');
    }
};
