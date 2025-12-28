<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Add foreign key constraint to transactions.wallet_id
        Schema::table('transactions', function (Blueprint $table) {
            $table->foreign('wallet_id')->references('id')->on('wallets')->onDelete('cascade');
        });
        
        // Add foreign key constraint to transactions.related_wallet_id
        Schema::table('transactions', function (Blueprint $table) {
            $table->foreign('related_wallet_id')->references('id')->on('wallets')->onDelete('cascade');
        });
        
        // Add foreign key constraint to transactions.idempotency_key_id
        Schema::table('transactions', function (Blueprint $table) {
            $table->foreign('idempotency_key_id')->references('id')->on('idempotency_keys')->onDelete('cascade');
        });
        
        // Add foreign key constraint to idempotency_keys.wallet_id
        Schema::table('idempotency_keys', function (Blueprint $table) {
            $table->foreign('wallet_id')->references('id')->on('wallets')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Drop foreign keys in reverse order
        Schema::table('idempotency_keys', function (Blueprint $table) {
            $table->dropForeign(['wallet_id']);
        });
        
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropForeign(['idempotency_key_id']);
        });
        
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropForeign(['related_wallet_id']);
        });
        
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropForeign(['wallet_id']);
        });
    }
};
