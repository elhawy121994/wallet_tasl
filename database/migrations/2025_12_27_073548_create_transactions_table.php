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
            $table->unsignedBigInteger('wallet_id')->index(); // Foreign key added in separate migration
            $table->unsignedBigInteger('related_wallet_id')->nullable(); // Foreign key added in separate migration
            $table->bigInteger('amount'); // always positive, in minor units
            $table->enum('debit_credit', ['debit', 'credit']); // for double-entry accounting
            $table->unsignedBigInteger('idempotency_key_id')->index(); // Foreign key added in separate migration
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
