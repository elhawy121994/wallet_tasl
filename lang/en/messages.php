<?php

return [
    'wallet' => [
        'created' => 'Wallet created successfully',
        'not_found' => 'Wallet not found',
        'retrieved' => 'Wallet retrieved successfully',
        'listed' => 'Wallets retrieved successfully',
    ],
    'transaction' => [
        'deposit_success' => 'Deposit completed successfully',
        'withdraw_success' => 'Withdrawal completed successfully',
        'transfer_success' => 'Transfer completed successfully',
        'history_retrieved' => 'Transaction history retrieved successfully',
    ],
    'error' => [
        'wallet_not_found' => 'Wallet not found',
        'insufficient_funds' => 'Insufficient funds',
        'invalid_amount' => 'Invalid amount. Amount must be a positive integer',
        'self_transfer' => 'Self-transfer is not allowed',
        'currency_mismatch' => 'Currency mismatch between wallets',
        'idempotency_key_required' => 'Idempotency-Key header is required',
        'invalid_idempotency_key' => 'Invalid idempotency key format. Must be a valid UUID',
        'invalid_currency' => 'Invalid currency format. Must be a valid ISO 4217 code (3 uppercase letters)',
        'validation_failed' => 'Validation failed',
        'server_error' => 'An error occurred while processing your request',
    ],
    'validation' => [
        'owner_name_required' => 'Owner name (username) is required',
        'owner_name_string' => 'Owner name must be a string',
        'owner_name_english_only' => 'Owner name must be in English only (alphanumeric and underscore)',
        'owner_name_not_found' => 'Username does not exist',
        'wallet_already_exists' => 'Wallet already exists for this username and currency',
        'wallet_already_exists_for_owner' => 'Wallet already exists for this username and currency',
        'amount_required' => 'Amount is required',
        'amount_integer' => 'Amount must be an integer',
        'amount_min' => 'Amount must be at least 1',
        'from_wallet_required' => 'Source wallet ID is required',
        'from_wallet_exists' => 'Source wallet does not exist',
        'to_wallet_required' => 'Destination wallet ID is required',
        'to_wallet_exists' => 'Destination wallet does not exist',
        'wallets_different' => 'Source and destination wallets must be different',
        'name_required' => 'Name is required',
        'email_required' => 'Email is required',
        'email_invalid' => 'Email must be a valid email address',
        'email_exists' => 'Email already exists',
        'username_required' => 'Username is required',
        'username_english_only' => 'Username must be in English only (alphanumeric and underscore)',
        'username_exists' => 'Username already exists',
        'password_required' => 'Password is required',
        'password_min' => 'Password must be at least 8 characters',
        'national_id_size' => 'National ID must be exactly 10 characters',
        'national_id_exists' => 'National ID already exists',
    ],
];



