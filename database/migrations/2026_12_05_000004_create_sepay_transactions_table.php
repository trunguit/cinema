<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Bank transfers reported by the SePay webhook: one row per SePay transaction
     * id (a retry or replay never adds a second), with the verdict sent back.
     */
    public function up(): void
    {
        Schema::create('sepay_transactions', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('sepay_id')->unique();
            $table->string('gateway', 50)->nullable();
            $table->dateTime('transaction_date')->nullable();
            $table->string('account_number', 50)->nullable();
            $table->string('code', 50)->nullable()->index();
            $table->string('transfer_type', 10)->nullable();
            $table->unsignedBigInteger('transfer_amount')->default(0);
            $table->string('reference_code', 100)->nullable();
            $table->foreignId('booking_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status', 20);
            $table->boolean('success')->default(false);
            $table->json('payload');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sepay_transactions');
    }
};
