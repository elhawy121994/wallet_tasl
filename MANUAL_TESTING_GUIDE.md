# Manual Testing Guide - Wallet Service API

This guide provides step-by-step instructions to manually test all features of the Wallet Service API.

## Prerequisites

1. **Start the Laravel server:**
```bash
php artisan serve
```
Server will run at: `http://localhost:8000`

2. **Run migrations and seed users:**
```bash
php artisan migrate
php artisan db:seed --class=UserSeeder
```

3. **Base URL:** `http://localhost:8000/api`

---

## Test Flow 1: Complete Wallet Lifecycle

### Step 1: Check Health
**Endpoint:** `GET /health`

**Request:**
```bash
curl -X GET http://localhost:8000/api/health
```

**Expected Response:**
```json
{
  "status": "ok"
}
```

**✅ Pass if:** Status code is 200 and response contains `{"status": "ok"}`

---

### Step 2: Create a User (if not seeded)
**Endpoint:** `POST /users`

**Request:**
```bash
curl -X POST http://localhost:8000/api/users \
  -H "Content-Type: application/json" \
  -d '{
    "name": "Ahmed Ali",
    "email": "ahmed@test.com",
    "username": "ahmed_ali",
    "password": "password123"
  }'
```

**Expected Response (201 Created):**
```json
{
  "id": 1,
  "name": "Ahmed Ali",
  "email": "ahmed@test.com",
  "username": "ahmed_ali",
  "national_id": null,
  "created_at": "2025-12-28 12:00:00"
}
```

**✅ Pass if:** 
- Status code is 201
- User is created with correct data
- Username is `ahmed_ali`

**Note:** If you ran the seeder, users already exist. Skip this step or use existing usernames.

---

### Step 3: Create Wallet for User
**Endpoint:** `POST /wallets`

**Request:**
```bash
curl -X POST http://localhost:8000/api/wallets \
  -H "Content-Type: application/json" \
  -d '{
    "owner_name": "ahmed_ali",
    "currency": "SAR"
  }'
```

**Expected Response (201 Created):**
```json
{
  "id": 1,
  "owner_name": "ahmed_ali",
  "currency": "SAR",
  "balance": 0,
  "balance_formatted": "0.00 SAR"
}
```

**✅ Pass if:**
- Status code is 201
- Balance is 0
- Currency is SAR
- Owner name matches username

**❌ Fail if:**
- Username doesn't exist (should return 422)
- Wallet already exists for this user+currency (should return 409)

---

### Step 4: Get Wallet Details
**Endpoint:** `GET /wallets/{id}`

**Request:**
```bash
curl -X GET http://localhost:8000/api/wallets/1
```

**Expected Response (200 OK):**
```json
{
  "id": 1,
  "owner_name": "ahmed_ali",
  "currency": "SAR",
  "balance": 0,
  "balance_formatted": "0.00 SAR"
}
```

**✅ Pass if:** Returns correct wallet with balance 0

---

### Step 5: Deposit Money (First Time)
**Endpoint:** `POST /wallets/{id}/deposit`

**Generate a UUID for Idempotency-Key:**
```bash
# On Mac/Linux:
uuidgen
# Example output: 550e8400-e29b-41d4-a716-446655440000
```

**Request:**
```bash
curl -X POST http://localhost:8000/api/wallets/1/deposit \
  -H "Content-Type: application/json" \
  -H "Idempotency-Key: 550e8400-e29b-41d4-a716-446655440000" \
  -d '{
    "amount": 10000
  }'
```

**Expected Response (200 OK):**
```json
{
  "id": 1,
  "type": "deposit",
  "amount": 10000,
  "amount_formatted": "100.00 SAR",
  "wallet_id": 1,
  "related_wallet_id": null,
  "created_at": "2025-12-28 12:05:00"
}
```

**✅ Pass if:**
- Status code is 200
- Transaction is created
- Amount is 10000 (100.00 SAR)

**Verify Balance:**
```bash
curl -X GET http://localhost:8000/api/wallets/1/balance
```

**Expected:** Balance should be 10000

---

### Step 6: Test Idempotency (Same Deposit with Same Key)
**Endpoint:** `POST /wallets/{id}/deposit`

**Request (Same Idempotency-Key):**
```bash
curl -X POST http://localhost:8000/api/wallets/1/deposit \
  -H "Content-Type: application/json" \
  -H "Idempotency-Key: 550e8400-e29b-41d4-a716-446655440000" \
  -d '{
    "amount": 10000
  }'
```

**Expected Response (200 OK):**
```json
{
  "id": 1,
  "type": "deposit",
  "amount": 10000,
  "amount_formatted": "100.00 SAR",
  "wallet_id": 1,
  "related_wallet_id": null,
  "created_at": "2025-12-28 12:05:00"
}
```

**✅ Pass if:**
- Returns same transaction ID
- Balance is still 10000 (NOT 20000)
- No duplicate money added

**Verify Balance Again:**
```bash
curl -X GET http://localhost:8000/api/wallets/1/balance
```

**Expected:** Balance should still be 10000 (not 20000)

---

### Step 7: Deposit with New Key (Should Add Money)
**Endpoint:** `POST /wallets/{id}/deposit`

**Generate New UUID:**
```bash
uuidgen
# Example: 660e8400-e29b-41d4-a716-446655440001
```

**Request:**
```bash
curl -X POST http://localhost:8000/api/wallets/1/deposit \
  -H "Content-Type: application/json" \
  -H "Idempotency-Key: 660e8400-e29b-41d4-a716-446655440001" \
  -d '{
    "amount": 5000
  }'
```

**Expected Response (200 OK):**
```json
{
  "id": 2,
  "type": "deposit",
  "amount": 5000,
  "amount_formatted": "50.00 SAR",
  "wallet_id": 1,
  "related_wallet_id": null,
  "created_at": "2025-12-28 12:06:00"
}
```

**✅ Pass if:**
- New transaction is created (different ID)
- Balance increases to 15000

**Verify Balance:**
```bash
curl -X GET http://localhost:8000/api/wallets/1/balance
```

**Expected:** Balance should be 15000 (100.00 + 50.00 = 150.00 SAR)

---

### Step 8: Withdraw Money
**Endpoint:** `POST /wallets/{id}/withdraw`

**Generate New UUID:**
```bash
uuidgen
# Example: 770e8400-e29b-41d4-a716-446655440002
```

**Request:**
```bash
curl -X POST http://localhost:8000/api/wallets/1/withdraw \
  -H "Content-Type: application/json" \
  -H "Idempotency-Key: 770e8400-e29b-41d4-a716-446655440002" \
  -d '{
    "amount": 3000
  }'
```

**Expected Response (200 OK):**
```json
{
  "id": 3,
  "type": "withdraw",
  "amount": 3000,
  "amount_formatted": "30.00 SAR",
  "wallet_id": 1,
  "related_wallet_id": null,
  "created_at": "2025-12-28 12:07:00"
}
```

**✅ Pass if:**
- Status code is 200
- Transaction is created
- Balance decreases

**Verify Balance:**
```bash
curl -X GET http://localhost:8000/api/wallets/1/balance
```

**Expected:** Balance should be 12000 (150.00 - 30.00 = 120.00 SAR)

---

### Step 9: Test Insufficient Funds
**Endpoint:** `POST /wallets/{id}/withdraw`

**Request (Try to withdraw more than balance):**
```bash
curl -X POST http://localhost:8000/api/wallets/1/withdraw \
  -H "Content-Type: application/json" \
  -H "Idempotency-Key: 880e8400-e29b-41d4-a716-446655440003" \
  -d '{
    "amount": 50000
  }'
```

**Expected Response (409 Conflict):**
```json
{
  "error": "رصيد غير كافٍ"
}
```
or in English:
```json
{
  "error": "Insufficient funds"
}
```

**✅ Pass if:**
- Status code is 409
- Error message indicates insufficient funds
- Balance remains unchanged (still 12000)

---

### Step 10: Create Second Wallet
**Endpoint:** `POST /wallets`

**Request:**
```bash
curl -X POST http://localhost:8000/api/wallets \
  -H "Content-Type: application/json" \
  -d '{
    "owner_name": "mohammed_hassan",
    "currency": "SAR"
  }'
```

**Expected Response (201 Created):**
```json
{
  "id": 2,
  "owner_name": "mohammed_hassan",
  "currency": "SAR",
  "balance": 0,
  "balance_formatted": "0.00 SAR"
}
```

**✅ Pass if:** Second wallet is created with ID 2

---

### Step 11: Deposit to Second Wallet
**Endpoint:** `POST /wallets/{id}/deposit`

**Generate New UUID:**
```bash
uuidgen
# Example: 990e8400-e29b-41d4-a716-446655440004
```

**Request:**
```bash
curl -X POST http://localhost:8000/api/wallets/2/deposit \
  -H "Content-Type: application/json" \
  -H "Idempotency-Key: 990e8400-e29b-41d4-a716-446655440004" \
  -d '{
    "amount": 20000
  }'
```

**Expected Response (200 OK):**
```json
{
  "id": 4,
  "type": "deposit",
  "amount": 20000,
  "amount_formatted": "200.00 SAR",
  "wallet_id": 2,
  "related_wallet_id": null,
  "created_at": "2025-12-28 12:10:00"
}
```

**✅ Pass if:** Second wallet now has 20000 balance

---

### Step 12: Transfer Between Wallets
**Endpoint:** `POST /transfers`

**Generate New UUID:**
```bash
uuidgen
# Example: aa0e8400-e29b-41d4-a716-446655440005
```

**Request:**
```bash
curl -X POST http://localhost:8000/api/transfers \
  -H "Content-Type: application/json" \
  -H "Idempotency-Key: aa0e8400-e29b-41d4-a716-446655440005" \
  -d '{
    "from_wallet_id": 1,
    "to_wallet_id": 2,
    "amount": 5000
  }'
```

**Expected Response (200 OK):**
```json
{
  "debit_transaction": {
    "id": 5,
    "type": "transfer",
    "amount": 5000,
    "amount_formatted": "50.00 SAR",
    "wallet_id": 1,
    "related_wallet_id": 2,
    "created_at": "2025-12-28 12:11:00"
  },
  "credit_transaction": {
    "id": 6,
    "type": "transfer",
    "amount": 5000,
    "amount_formatted": "50.00 SAR",
    "wallet_id": 2,
    "related_wallet_id": 1,
    "created_at": "2025-12-28 12:11:00"
  }
}
```

**✅ Pass if:**
- Status code is 200
- Two transactions created (debit and credit)
- Both have same timestamp
- Both reference each other's wallet IDs

**Verify Balances:**
```bash
# Wallet 1
curl -X GET http://localhost:8000/api/wallets/1/balance
# Expected: 7000 (12000 - 5000)

# Wallet 2
curl -X GET http://localhost:8000/api/wallets/2/balance
# Expected: 25000 (20000 + 5000)
```

**✅ Pass if:** Balances are correct

---

### Step 13: Test Self-Transfer (Should Fail)
**Endpoint:** `POST /transfers`

**Request:**
```bash
curl -X POST http://localhost:8000/api/transfers \
  -H "Content-Type: application/json" \
  -H "Idempotency-Key: bb0e8400-e29b-41d4-a716-446655440006" \
  -d '{
    "from_wallet_id": 1,
    "to_wallet_id": 1,
    "amount": 1000
  }'
```

**Expected Response (422 Unprocessable Entity):**
```json
{
  "error": "التحويل الذاتي غير مسموح"
}
```
or in English:
```json
{
  "error": "Self-transfer is not allowed"
}
```

**✅ Pass if:**
- Status code is 422
- Error message indicates self-transfer is not allowed
- Balances remain unchanged

---

### Step 14: Test Transfer Idempotency
**Endpoint:** `POST /transfers`

**Request (Same Idempotency-Key as Step 12):**
```bash
curl -X POST http://localhost:8000/api/transfers \
  -H "Content-Type: application/json" \
  -H "Idempotency-Key: aa0e8400-e29b-41d4-a716-446655440005" \
  -d '{
    "from_wallet_id": 1,
    "to_wallet_id": 2,
    "amount": 5000
  }'
```

**Expected Response (200 OK):**
```json
{
  "debit_transaction": {
    "id": 5,
    "type": "transfer",
    "amount": 5000,
    ...
  },
  "credit_transaction": {
    "id": 6,
    "type": "transfer",
    "amount": 5000,
    ...
  }
}
```

**✅ Pass if:**
- Returns same transaction IDs (5 and 6)
- Balances remain unchanged
- No duplicate transfer

---

### Step 15: Get Transaction History
**Endpoint:** `GET /wallets/{id}/transactions`

**Request:**
```bash
curl -X GET http://localhost:8000/api/wallets/1/transactions
```

**Expected Response (200 OK):**
```json
[
  {
    "id": 5,
    "type": "transfer",
    "amount": 5000,
    "amount_formatted": "50.00 SAR",
    "wallet_id": 1,
    "related_wallet_id": 2,
    "created_at": "2025-12-28 12:11:00"
  },
  {
    "id": 3,
    "type": "withdraw",
    "amount": 3000,
    "amount_formatted": "30.00 SAR",
    "wallet_id": 1,
    "related_wallet_id": null,
    "created_at": "2025-12-28 12:07:00"
  },
  {
    "id": 2,
    "type": "deposit",
    "amount": 5000,
    "amount_formatted": "50.00 SAR",
    "wallet_id": 1,
    "related_wallet_id": null,
    "created_at": "2025-12-28 12:06:00"
  },
  {
    "id": 1,
    "type": "deposit",
    "amount": 10000,
    "amount_formatted": "100.00 SAR",
    "wallet_id": 1,
    "related_wallet_id": null,
    "created_at": "2025-12-28 12:05:00"
  }
]
```

**✅ Pass if:**
- Transactions are in chronological order (newest first)
- All transactions for wallet 1 are returned
- Each transaction has correct data

---

### Step 16: Filter Transaction History by Type
**Endpoint:** `GET /wallets/{id}/transactions?type=deposit`

**Request:**
```bash
curl -X GET "http://localhost:8000/api/wallets/1/transactions?type=deposit"
```

**Expected Response (200 OK):**
```json
[
  {
    "id": 2,
    "type": "deposit",
    ...
  },
  {
    "id": 1,
    "type": "deposit",
    ...
  }
]
```

**✅ Pass if:**
- Only deposit transactions are returned
- No withdraw or transfer transactions

---

### Step 17: List All Wallets
**Endpoint:** `GET /wallets`

**Request:**
```bash
curl -X GET http://localhost:8000/api/wallets
```

**Expected Response (200 OK):**
```json
[
  {
    "id": 1,
    "owner_name": "ahmed_ali",
    "currency": "SAR",
    "balance": 7000,
    "balance_formatted": "70.00 SAR"
  },
  {
    "id": 2,
    "owner_name": "mohammed_hassan",
    "currency": "SAR",
    "balance": 25000,
    "balance_formatted": "250.00 SAR"
  }
]
```

**✅ Pass if:** All wallets are returned

---

### Step 18: Filter Wallets by Owner
**Endpoint:** `GET /wallets?owner_name=ahmed_ali`

**Request:**
```bash
curl -X GET "http://localhost:8000/api/wallets?owner_name=ahmed_ali"
```

**Expected Response (200 OK):**
```json
[
  {
    "id": 1,
    "owner_name": "ahmed_ali",
    "currency": "SAR",
    "balance": 7000,
    "balance_formatted": "70.00 SAR"
  }
]
```

**✅ Pass if:** Only wallets for `ahmed_ali` are returned

---

### Step 19: Filter Wallets by Currency
**Endpoint:** `GET /wallets?currency=SAR`

**Request:**
```bash
curl -X GET "http://localhost:8000/api/wallets?currency=SAR"
```

**Expected Response (200 OK):**
```json
[
  {
    "id": 1,
    "owner_name": "ahmed_ali",
    "currency": "SAR",
    ...
  },
  {
    "id": 2,
    "owner_name": "mohammed_hassan",
    "currency": "SAR",
    ...
  }
]
```

**✅ Pass if:** Only SAR wallets are returned

---

## Test Flow 2: Error Cases

### Test 1: Invalid Amount (Zero)
**Endpoint:** `POST /wallets/{id}/deposit`

**Request:**
```bash
curl -X POST http://localhost:8000/api/wallets/1/deposit \
  -H "Content-Type: application/json" \
  -H "Idempotency-Key: cc0e8400-e29b-41d4-a716-446655440007" \
  -d '{
    "amount": 0
  }'
```

**Expected Response (422 Unprocessable Entity):**
```json
{
  "message": "The amount must be at least 1.",
  "errors": {
    "amount": ["المبلغ يجب أن يكون على الأقل 1"]
  }
}
```

**✅ Pass if:** Status code is 422 and error indicates amount must be at least 1

---

### Test 2: Missing Idempotency-Key
**Endpoint:** `POST /wallets/{id}/deposit`

**Request:**
```bash
curl -X POST http://localhost:8000/api/wallets/1/deposit \
  -H "Content-Type: application/json" \
  -d '{
    "amount": 1000
  }'
```

**Expected Response (400 Bad Request):**
```json
{
  "error": "مفتاح Idempotency-Key مطلوب في الرأس"
}
```

**✅ Pass if:** Status code is 400 and error indicates Idempotency-Key is required

---

### Test 3: Invalid Idempotency-Key Format
**Endpoint:** `POST /wallets/{id}/deposit`

**Request:**
```bash
curl -X POST http://localhost:8000/api/wallets/1/deposit \
  -H "Content-Type: application/json" \
  -H "Idempotency-Key: invalid-key" \
  -d '{
    "amount": 1000
  }'
```

**Expected Response (422 Unprocessable Entity):**
```json
{
  "error": "تنسيق مفتاح idempotency غير صحيح. يجب أن يكون UUID صالحاً"
}
```

**✅ Pass if:** Status code is 422 and error indicates invalid UUID format

---

### Test 4: Wallet Not Found
**Endpoint:** `GET /wallets/999`

**Request:**
```bash
curl -X GET http://localhost:8000/api/wallets/999
```

**Expected Response (404 Not Found):**
```json
{
  "error": "المحفظة غير موجودة"
}
```

**✅ Pass if:** Status code is 404 and error indicates wallet not found

---

### Test 5: Currency Mismatch (if you have different currency wallets)
**Endpoint:** `POST /transfers`

**Note:** This test requires wallets with different currencies. Create a USD wallet first.

**Request:**
```bash
curl -X POST http://localhost:8000/api/transfers \
  -H "Content-Type: application/json" \
  -H "Idempotency-Key: dd0e8400-e29b-41d4-a716-446655440008" \
  -d '{
    "from_wallet_id": 1,
    "to_wallet_id": 3,
    "amount": 1000
  }'
```

**Expected Response (422 Unprocessable Entity):**
```json
{
  "error": "عدم تطابق العملة بين المحافظ"
}
```

**✅ Pass if:** Status code is 422 and error indicates currency mismatch

---

## Test Flow 3: Edge Cases

### Test 1: Maximum Amount
**Endpoint:** `POST /wallets/{id}/deposit`

**Request:**
```bash
curl -X POST http://localhost:8000/api/wallets/1/deposit \
  -H "Content-Type: application/json" \
  -H "Idempotency-Key: ee0e8400-e29b-41d4-a716-446655440009" \
  -d '{
    "amount": 999999999999
  }'
```

**✅ Pass if:** Large amounts are handled correctly

---

### Test 2: Transaction History Pagination
**Endpoint:** `GET /wallets/{id}/transactions?page=1&limit=2`

**Request:**
```bash
curl -X GET "http://localhost:8000/api/wallets/1/transactions?page=1&limit=2"
```

**Expected Response (200 OK):**
```json
[
  {
    "id": 5,
    ...
  },
  {
    "id": 3,
    ...
  }
]
```

**✅ Pass if:** Only 2 transactions are returned (pagination works)

---

## Final Verification

### Check Final Balances

**Wallet 1:**
```bash
curl -X GET http://localhost:8000/api/wallets/1/balance
```
**Expected:** 7000 (70.00 SAR)

**Wallet 2:**
```bash
curl -X GET http://localhost:8000/api/wallets/2/balance
```
**Expected:** 25000 (250.00 SAR)

### Verify All Transactions

**Wallet 1 Transactions:**
```bash
curl -X GET http://localhost:8000/api/wallets/1/transactions
```
**Expected:** 4 transactions (2 deposits, 1 withdraw, 1 transfer debit)

**Wallet 2 Transactions:**
```bash
curl -X GET http://localhost:8000/api/wallets/2/transactions
```
**Expected:** 2 transactions (1 deposit, 1 transfer credit)

---

## Test Summary Checklist

- [ ] Health endpoint works
- [ ] User creation works
- [ ] Wallet creation works
- [ ] Deposit works and adds to balance
- [ ] Idempotency prevents duplicate deposits
- [ ] Withdraw works and subtracts from balance
- [ ] Insufficient funds are rejected
- [ ] Transfer works atomically (both wallets updated)
- [ ] Self-transfer is rejected
- [ ] Transfer idempotency works
- [ ] Transaction history is chronological
- [ ] Filters work (type, owner, currency)
- [ ] Error cases return correct status codes
- [ ] All balances are correct

---

## Notes

1. **UUID Generation:** Use `uuidgen` on Mac/Linux or online UUID generator
2. **Language:** Add `-H "Accept-Language: ar"` for Arabic responses
3. **Base URL:** Change `localhost:8000` if your server runs on different port
4. **Database:** Make sure database is clean or adjust expected IDs accordingly

---

## Quick Test Script

Save this as `quick_test.sh`:

```bash
#!/bin/bash

BASE_URL="http://localhost:8000/api"

echo "1. Health Check"
curl -X GET $BASE_URL/health
echo -e "\n\n"

echo "2. Create Wallet"
curl -X POST $BASE_URL/wallets \
  -H "Content-Type: application/json" \
  -d '{"owner_name": "ahmed_ali", "currency": "SAR"}'
echo -e "\n\n"

echo "3. Deposit"
curl -X POST $BASE_URL/wallets/1/deposit \
  -H "Content-Type: application/json" \
  -H "Idempotency-Key: $(uuidgen)" \
  -d '{"amount": 10000}'
echo -e "\n\n"

echo "4. Get Balance"
curl -X GET $BASE_URL/wallets/1/balance
echo -e "\n\n"
```

Make it executable:
```bash
chmod +x quick_test.sh
./quick_test.sh
```

