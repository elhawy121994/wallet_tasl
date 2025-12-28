<?php

use App\Http\Controllers\HealthController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\WalletController;
use Illuminate\Support\Facades\Route;

Route::get('/health', [HealthController::class, 'index']);

Route::post('users', [UserController::class, 'store']);

Route::apiResource('wallets', WalletController::class);
Route::post('wallets/{wallet}/deposit', [WalletController::class, 'deposit']);
Route::post('wallets/{wallet}/withdraw', [WalletController::class, 'withdraw']);
Route::get('wallets/{wallet}/balance', [WalletController::class, 'balance']);
Route::get('wallets/{wallet}/transactions', [WalletController::class, 'transactions']);

Route::post('transfers', [TransactionController::class, 'transfer']);



