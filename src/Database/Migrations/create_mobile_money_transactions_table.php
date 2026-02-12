<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create(config('mobile-money.database.transactions_table', 'mobile_money_transactions'), function (Blueprint $table) {
            $table->id();
            $table->string('provider'); // mtn, airtel
            $table->string('type'); // collection, disbursement
            $table->string('transaction_id')->unique()->nullable();
            $table->string('reference')->unique();
            $table->string('phone');
            $table->decimal('amount', 15, 2);
            $table->string('currency', 3);
            $table->string('status')->default('pending'); // pending, success, failed
            $table->json('metadata')->nullable();
            $table->json('provider_response')->nullable();
            $table->json('callback_data')->nullable();
            $table->timestamps();

            $table->index(['provider', 'status']);
            $table->index(['transaction_id']);
            $table->index(['reference']);
            $table->index(['phone']);
            $table->index(['created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(config('mobile-money.database.transactions_table', 'mobile_money_transactions'));
    }
};
