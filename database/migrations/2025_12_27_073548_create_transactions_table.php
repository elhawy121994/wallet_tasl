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
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->enum('type', ['deposit', 'withdraw', 'transfer']);
            $table->foreignId('wallet_id')->constrained('wallets')->onDelete('cascade')->index();
            $table->foreignId('related_wallet_id')->nullable()->constrained('wallets')->onDelete('cascade');
            $table->bigInteger('amount'); // always positive, in minor units
            $table->enum('debit_credit', ['debit', 'credit']); // for double-entry accounting
            $table->foreignId('idempotency_key_id')->constrained('idempotency_keys')->onDelete('cascade')->index();
            $table->timestamp('created_at')->index(); // for chronological queries
            
            // Indexes for filtering
            $table->index('type');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
