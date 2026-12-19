<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('coupons', function (Blueprint $table) {
            $table->unsignedInteger('min_subtotal')->default(0)->after('value');
            $table->unsignedInteger('usage_limit')->nullable()->after('min_subtotal');
            $table->unsignedInteger('used_count')->default(0)->after('usage_limit');
            $table->timestamp('expires_at')->nullable()->after('used_count');
        });
    }

    public function down(): void
    {
        Schema::table('coupons', function (Blueprint $table) {
            $table->dropColumn(['min_subtotal', 'usage_limit', 'used_count', 'expires_at']);
        });
    }
};
