# API Endpoints - cURL Examples

Base URL: `http://localhost:8000/api`

## Health Check

### GET /health
```bash
curl -X GET http://localhost:8000/api/health
```

**Response:**
```json
{
  "status": "ok"
}
```

---

## User Management

### 0. Create User

**POST** `/users`

Creates a new user. Users must be created before creating wallets, as wallet `owner_name` must match a valid `username`.

```bash
curl -X POST http://localhost:8000/api/users \
  -H "Content-Type: application/json" \
  -H "Accept-Language: ar" \
  -d '{
    "name": "Ahmed Ali",
    "email": "ahmed.ali@example.com",
    "username": "ahmed_ali",
    "password": "password123",
    "national_id": "1234567890"
  }'
```

**Minimal Request:**
```bash
curl -X POST http://localhost:8000/api/users \
  -H "Content-Type: application/json" \
  -d '{
    "name": "Ahmed Ali",
    "email": "ahmed.ali@example.com",
    "username": "ahmed_ali",
    "password": "password123"
  }'
```

**Note:** 
- `username` must be in English only (alphanumeric and underscore)
- `username` must be unique
- `email` must be unique
- `password` must be at least 8 characters
- `national_id` is optional (10 characters, unique if provided)

**Response (201 Created):**
```json
{
  "id": 1,
  "name": "Ahmed Ali",
  "email": "ahmed.ali@example.com",
  "username": "ahmed_ali",
  "national_id": "1234567890",
  "created_at": "2025-12-27 10:00:00"
}
```

**Error Response (422 - Username already exists):**
```json
{
  "message": "The username has already been taken.",
  "errors": {
    "username": ["اسم المستخدم موجود بالفعل"]
  }
}
```

**Error Response (422 - Invalid username format):**
```json
{
  "message": "The username must be in English only (alphanumeric and underscore).",
  "errors": {
    "username": ["اسم المستخدم يجب أن يكون بالإنجليزية فقط (أحرف وأرقام وشرطة سفلية)"]
  }
}
```

---

## Wallet Management

### 1. Create Wallet
**POST** `/wallets`

```bash
curl -X POST http://localhost:8000/api/wallets \
  -H "Content-Type: application/json" \
  -H "Accept-Language: ar" \
  -d '{
    "owner_name": "ahmed_ali",
    "currency": "SAR"
  }'
```

**Minimal Request (currency defaults to SAR):**
```bash
curl -X POST http://localhost:8000/api/wallets \
  -H "Content-Type: application/json" \
  -d '{
    "owner_name": "ahmed_ali"
  }'
```

**Note:** `owner_name` must be a valid username (English only: alphanumeric and underscore) that exists in the users table.

**Response (201 Created):**
```json
{
  "id": 1,
  "owner_name": "ahmed_ali",
  "currency": "SAR",
  "balance": 0,
  "balance_formatted": "0.00 SAR"
}
```

---

### 2. Get Wallet
**GET** `/wallets/{id}`

```bash
curl -X GET http://localhost:8000/api/wallets/1 \
  -H "Accept-Language: ar"
```

**Response (200 OK):**
```json
{
  "id": 1,
  "owner_name": "ahmed_ali",
  "currency": "SAR",
  "balance": 10050,
  "balance_formatted": "100.50 SAR"
}
```

---

### 3. List Wallets
**GET** `/wallets`

**List all wallets:**
```bash
curl -X GET http://localhost:8000/api/wallets
```

**Filter by owner_name:**
```bash
curl -X GET "http://localhost:8000/api/wallets?owner_name=ahmed_ali"
```

**Filter by currency:**
```bash
curl -X GET "http://localhost:8000/api/wallets?currency=SAR"
```

**Filter by both:**
```bash
curl -X GET "http://localhost:8000/api/wallets?owner_name=ahmed_ali&currency=SAR"
```

**Response (200 OK):**
```json
[
  {
    "id": 1,
    "owner_name": "ahmed_ali",
    "currency": "SAR",
    "balance": 10050,
    "balance_formatted": "100.50 SAR"
  }
]
```

---

### 4. Get Wallet Balance
**GET** `/wallets/{id}/balance`

```bash
curl -X GET http://localhost:8000/api/wallets/1/balance \
  -H "Accept-Language: ar"
```

**Response (200 OK):**
```json
{
  "id": 1,
  "owner_name": "ahmed_ali",
  "currency": "SAR",
  "balance": 10050,
  "balance_formatted": "100.50 SAR"
}
```

---

## Deposits & Withdrawals

### 5. Deposit
**POST** `/wallets/{id}/deposit`

```bash
curl -X POST http://localhost:8000/api/wallets/1/deposit \
  -H "Content-Type: application/json" \
  -H "Idempotency-Key: 550e8400-e29b-41d4-a716-446655440000" \
  -H "Accept-Language: ar" \
  -d '{
    "amount": 10000
  }'
```

**Note:** 
- `amount` is in minor units (halalas for SAR)
- 10000 = 100.00 SAR
- `Idempotency-Key` header is **required** (UUID format)

**Response (200 OK):**
```json
{
  "id": 1,
  "type": "deposit",
  "amount": 10000,
  "amount_formatted": "100.00 SAR",
  "wallet_id": 1,
  "related_wallet_id": null,
  "created_at": "2025-12-27 10:30:00"
}
```

**Error Response (400 Bad Request - Missing Idempotency Key):**
```json
{
  "error": "مفتاح Idempotency-Key مطلوب في الرأس"
}
```

---

### 6. Withdraw
**POST** `/wallets/{id}/withdraw`

```bash
curl -X POST http://localhost:8000/api/wallets/1/withdraw \
  -H "Content-Type: application/json" \
  -H "Idempotency-Key: 550e8400-e29b-41d4-a716-446655440001" \
  -H "Accept-Language: ar" \
  -d '{
    "amount": 5000
  }'
```

**Response (200 OK):**
```json
{
  "id": 2,
  "type": "withdraw",
  "amount": 5000,
  "amount_formatted": "50.00 SAR",
  "wallet_id": 1,
  "related_wallet_id": null,
  "created_at": "2025-12-27 10:35:00"
}
```

**Error Response (409 Conflict - Insufficient Funds):**
```json
{
  "error": "رصيد غير كافٍ"
}
```

---

## Transfers

### 7. Transfer Between Wallets
**POST** `/transfers`

```bash
curl -X POST http://localhost:8000/api/transfers \
  -H "Content-Type: application/json" \
  -H "Idempotency-Key: 550e8400-e29b-41d4-a716-446655440002" \
  -H "Accept-Language: ar" \
  -d '{
    "from_wallet_id": 1,
    "to_wallet_id": 2,
    "amount": 3000
  }'
```

**Response (200 OK):**
```json
{
  "debit_transaction": {
    "id": 3,
    "type": "transfer",
    "amount": 3000,
    "amount_formatted": "30.00 SAR",
    "wallet_id": 1,
    "related_wallet_id": 2,
    "created_at": "2025-12-27 10:40:00"
  },
  "credit_transaction": {
    "id": 4,
    "type": "transfer",
    "amount": 3000,
    "amount_formatted": "30.00 SAR",
    "wallet_id": 2,
    "related_wallet_id": 1,
    "created_at": "2025-12-27 10:40:00"
  }
}
```

**Error Responses:**

**Self-transfer (422 Unprocessable Entity):**
```json
{
  "error": "التحويل الذاتي غير مسموح"
}
```

**Currency mismatch (422 Unprocessable Entity):**
```json
{
  "error": "عدم تطابق العملة بين المحافظ"
}
```

**Insufficient funds (409 Conflict):**
```json
{
  "error": "رصيد غير كافٍ"
}
```

---

## Transaction History

### 8. Get Transaction History
**GET** `/wallets/{id}/transactions`

**Get all transactions:**
```bash
curl -X GET http://localhost:8000/api/wallets/1/transactions
```

**Filter by type:**
```bash
curl -X GET "http://localhost:8000/api/wallets/1/transactions?type=deposit"
```

**Filter by date range:**
```bash
curl -X GET "http://localhost:8000/api/wallets/1/transactions?date_from=2025-12-01&date_to=2025-12-31"
```

**With pagination:**
```bash
curl -X GET "http://localhost:8000/api/wallets/1/transactions?page=1&limit=15"
```

**Combined filters:**
```bash
curl -X GET "http://localhost:8000/api/wallets/1/transactions?type=deposit&date_from=2025-12-01&page=1&limit=15"
```

**Response (200 OK):**
```json
[
  {
    "id": 1,
    "type": "deposit",
    "amount": 10000,
    "amount_formatted": "100.00 SAR",
    "wallet_id": 1,
    "related_wallet_id": null,
    "created_at": "2025-12-27 10:30:00"
  },
  {
    "id": 2,
    "type": "withdraw",
    "amount": 5000,
    "amount_formatted": "50.00 SAR",
    "wallet_id": 1,
    "related_wallet_id": null,
    "created_at": "2025-12-27 10:35:00"
  }
]
```

---

## Complete Workflow Example

### Scenario: Create users, wallets, deposit, withdraw, and transfer

**0. Create Users (if not seeded):**
```bash
# Create User 1
curl -X POST http://localhost:8000/api/users \
  -H "Content-Type: application/json" \
  -d '{"name": "Ahmed Ali", "email": "ahmed@example.com", "username": "ahmed_ali", "password": "password123"}'

# Create User 2
curl -X POST http://localhost:8000/api/users \
  -H "Content-Type: application/json" \
  -d '{"name": "Mohammed Hassan", "email": "mohammed@example.com", "username": "mohammed_hassan", "password": "password123"}'
```

**Note:** Alternatively, run `php artisan db:seed --class=UserSeeder` to seed 5 sample users.

**1. Create Wallet 1:**
```bash
curl -X POST http://localhost:8000/api/wallets \
  -H "Content-Type: application/json" \
  -d '{"owner_name": "ahmed_ali", "currency": "SAR"}'
```
**Response:** `{"id": 1, ...}`

**2. Create Wallet 2:**
```bash
curl -X POST http://localhost:8000/api/wallets \
  -H "Content-Type: application/json" \
  -d '{"owner_name": "mohammed_hassan", "currency": "SAR"}'
```
**Response:** `{"id": 2, ...}`

**Note:** Make sure the usernames (`ahmed_ali`, `mohammed_hassan`) exist in the `users` table before creating wallets.

**3. Deposit 100.00 SAR to Wallet 1:**
```bash
curl -X POST http://localhost:8000/api/wallets/1/deposit \
  -H "Content-Type: application/json" \
  -H "Idempotency-Key: 550e8400-e29b-41d4-a716-446655440000" \
  -d '{"amount": 10000}'
```

**4. Withdraw 30.00 SAR from Wallet 1:**
```bash
curl -X POST http://localhost:8000/api/wallets/1/withdraw \
  -H "Content-Type: application/json" \
  -H "Idempotency-Key: 550e8400-e29b-41d4-a716-446655440001" \
  -d '{"amount": 3000}'
```

**5. Transfer 50.00 SAR from Wallet 1 to Wallet 2:**
```bash
curl -X POST http://localhost:8000/api/transfers \
  -H "Content-Type: application/json" \
  -H "Idempotency-Key: 550e8400-e29b-41d4-a716-446655440002" \
  -d '{
    "from_wallet_id": 1,
    "to_wallet_id": 2,
    "amount": 5000
  }'
```

**6. Check Wallet 1 Balance:**
```bash
curl -X GET http://localhost:8000/api/wallets/1/balance
```
**Expected:** Balance = 2000 (20.00 SAR)

**7. Check Wallet 2 Balance:**
```bash
curl -X GET http://localhost:8000/api/wallets/2/balance
```
**Expected:** Balance = 5000 (50.00 SAR)

**8. Get Transaction History for Wallet 1:**
```bash
curl -X GET http://localhost:8000/api/wallets/1/transactions
```

---

## Language Selection

### English (Default)
```bash
curl -X GET http://localhost:8000/api/wallets/1 \
  -H "Accept-Language: en"
```

### Arabic
```bash
curl -X GET http://localhost:8000/api/wallets/1 \
  -H "Accept-Language: ar"
```

### Using X-Locale Header
```bash
curl -X GET http://localhost:8000/api/wallets/1 \
  -H "X-Locale: ar"
```

---

## Error Examples

### Missing Required Field
```bash
curl -X POST http://localhost:8000/api/wallets \
  -H "Content-Type: application/json" \
  -d '{"currency": "SAR"}'
```
**Response (422):**
```json
{
  "message": "The owner name field is required.",
  "errors": {
    "owner_name": ["اسم المالك (اسم المستخدم) مطلوب"]
  }
}
```

### Invalid Username (Not English)
```bash
curl -X POST http://localhost:8000/api/wallets \
  -H "Content-Type: application/json" \
  -d '{"owner_name": "أحمد علي", "currency": "SAR"}'
```
**Response (422):**
```json
{
  "message": "The owner name must be in English only (alphanumeric and underscore).",
  "errors": {
    "owner_name": ["اسم المالك يجب أن يكون بالإنجليزية فقط (أحرف وأرقام وشرطة سفلية)"]
  }
}
```

### Username Not Found
```bash
curl -X POST http://localhost:8000/api/wallets \
  -H "Content-Type: application/json" \
  -d '{"owner_name": "nonexistent_user", "currency": "SAR"}'
```
**Response (422):**
```json
{
  "message": "The selected owner name is invalid.",
  "errors": {
    "owner_name": ["اسم المستخدم غير موجود"]
  }
}
```

### Invalid Amount (Zero)
```bash
curl -X POST http://localhost:8000/api/wallets/1/deposit \
  -H "Content-Type: application/json" \
  -H "Idempotency-Key: 550e8400-e29b-41d4-a716-446655440000" \
  -d '{"amount": 0}'
```
**Response (422):**
```json
{
  "error": "مبلغ غير صحيح. يجب أن يكون المبلغ عدداً صحيحاً موجباً"
}
```

### Wallet Not Found
```bash
curl -X GET http://localhost:8000/api/wallets/999
```
**Response (404):**
```json
{
  "error": "المحفظة غير موجودة"
}
```

---

## Notes

1. **Amount Format**: All amounts are in minor units (integers)
   - 100.50 SAR = 10050 (halalas)
   - Always use integers, never decimals

2. **Owner Name (Username)**: Must be a valid username from the users table
   - English only: alphanumeric characters and underscore (e.g., `ahmed_ali`, `user123`)
   - Must exist in the `users` table as a `username`
   - No spaces or special characters allowed

3. **Idempotency Key**: Required for deposit, withdraw, and transfer operations
   - Must be a valid UUID format
   - Same key returns existing transaction (prevents duplicates)

4. **Currency**: Defaults to "SAR" if not provided
   - Must be ISO 4217 format (3 uppercase letters)

5. **Language**: Set via `Accept-Language` or `X-Locale` header
   - Supported: `en` (English), `ar` (Arabic)
   - Default: English

6. **Pagination**: Transaction history supports pagination
   - Default: 15 items per page
   - Use `page` and `limit` query parameters

