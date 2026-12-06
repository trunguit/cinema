<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The payment step: when the customer reached it (the hold restarts once
     * then) and the contact the tickets are sent to.
     */
    public function up(): void
    {
        Schema::table('bookings', function (Blueprint $table): void {
            $table->dateTime('checkout_started_at')->nullable()->after('expires_at');
            $table->string('customer_name', 100)->nullable()->after('checkout_started_at');
            $table->string('customer_email')->nullable()->after('customer_name');
            $table->string('customer_phone', 20)->nullable()->after('customer_email');
        });
    }

    public function down(): void
    {
        Schema::table('bookings', function (Blueprint $table): void {
            $table->dropColumn(['checkout_started_at', 'customer_name', 'customer_email', 'customer_phone']);
        });
    }
};
