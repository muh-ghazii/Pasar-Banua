<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            // Null = pesanan tanpa payment gateway (COD dan pesanan lama).
            $table->string('payment_status', 20)->nullable()->after('payment_method')->index();
            $table->string('payment_channel', 40)->nullable()->after('payment_status');
            $table->string('payment_redirect_url')->nullable()->after('payment_channel');
            $table->timestamp('payment_expires_at')->nullable()->after('payment_redirect_url');
            $table->timestamp('paid_at')->nullable()->after('payment_expires_at');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['payment_status']);
            $table->dropColumn(['payment_status', 'payment_channel', 'payment_redirect_url', 'payment_expires_at', 'paid_at']);
        });
    }
};
