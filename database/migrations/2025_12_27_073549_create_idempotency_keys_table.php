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
        Schema::create('idempotency_keys', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique()->index(); // UUID
            $table->unsignedBigInteger('wallet_id')->nullable()->index(); // Foreign key added in separate migration
            $table->bigInteger('amount');
            $table->enum('type', ['deposit', 'withdraw', 'transfer']);
            $table->timestamp('processed_at')->nullable();
            $table->timestamp('created_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('idempotency_keys');
    }
};
