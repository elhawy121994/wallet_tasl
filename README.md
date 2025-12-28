# Wallet Service REST API

A production-ready Wallet Service REST API built with Laravel 12, following SOLID principles, Clean Code practices, and a simple layered architecture.

## Features

- **Wallet Management**: Create and manage wallets with owner names and currency support
- **Deposits & Withdrawals**: Idempotent operations with balance validation
- **Transfers**: Atomic double-entry accounting transfers between wallets
- **Transaction History**: Chronological transaction records with filtering and pagination
- **Idempotency**: Prevents duplicate transactions using idempotency keys
- **Money Handling**: All amounts stored as integers (minor units) for precision
- **SAR Support**: Optimized for Saudi Riyal (SAR) with proper formatting
- **Internationalization**: Multi-language support (English and Arabic) with automatic locale detection

## Architecture

The solution follows a clean layered architecture with clear separation of concerns:

```
Domain Layer
├── Entities (Wallet, Transaction)
├── Value Objects (Money, Currency, IdempotencyKey)
├── Exceptions (Domain-specific exceptions)
└── Repository Interfaces

Application Layer
├── Use Cases (Business logic orchestration)
├── DTOs (Data Transfer Objects)
└── Services (MoneyFormatter, DatabaseTransactionManager)

Infrastructure Layer
├── Eloquent Models
├── Repository Implementations
└── Database Migrations

HTTP Layer
├── Controllers (Thin, delegate to use cases)
├── Form Requests (Validation)
└── API Resources (Response formatting)
```

### Key Principles

- **SOLID Principles**: Strictly applied throughout
- **Dependency Injection**: All dependencies injected via constructor
- **Interface Segregation**: Repository interfaces for abstraction
- **Single Responsibility**: Each class has one clear purpose
- **No Fat Models**: Business logic lives in use cases, not models
- **No Static Helpers**: All functionality through dependency injection

## Setup Instructions

### Prerequisites

- PHP 8.2 or higher
- Composer
- MySQL/PostgreSQL/SQLite
- Laravel 12

### Installation

1. Clone the repository:
```bash
git clone git@github.com:elhawy121994/wallet_service.git
cd wallet_service
```

2. Install dependencies:
```bash
composer install
```

3. Copy environment file:
```bash
cp .env.example .env
```

4. Generate application key:
```bash
php artisan key:generate
```

5. Configure database in `.env`:
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=wallet_service
DB_USERNAME=your_username
DB_PASSWORD=your_password
```

6. Run migrations:
```bash
php artisan migrate
```

7. Seed sample users (optional but recommended):
```bash
php artisan db:seed --class=UserSeeder
```

This will create 5 sample users with usernames:
- `ahmed_ali`
- `mohammed_hassan`
- `sara_ahmed`
- `omar_khaled`
- `fatima_ali`

**Note:** You can also create users via the API endpoint `POST /api/users` (see API Endpoints section).

8. Start the development server:
```bash
php artisan serve
```

The API will be available at `http://localhost:8000`

## API Endpoints

### Base URL
```
http://localhost:8000/api
```

### Health Check

**GET** `/health`

Returns the health status of the API.

**Response:**
```json
{
  "status": "ok"
}
```

### User Management

#### Create User

**POST** `/users`

Creates a new user. Users must be created before creating wallets, as wallet `owner_name` must match a valid `username`.

**Request Body:**
```json
{
  "name": "Ahmed Ali",
  "email": "ahmed.ali@example.com",
  "username": "ahmed_ali",
  "password": "password123",
  "national_id": "1234567890"
}
```

**Note:** 
- `username` is required and must be in English only (alphanumeric and underscore)
- `username` must be unique
- `email` must be unique
- `password` must be at least 8 characters
- `national_id` is optional (10 characters, unique if provided)

**Response:** `201 Created`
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

---

### Wallet Management

#### Create Wallet

**POST** `/wallets`

Creates a new wallet with initial balance of 0.

**Request Body:**
```json
{
  "owner_name": "ahmed_ali",
  "currency": "SAR"
}
```

**Note:** 
- `owner_name` is required and must be a valid username (English only: alphanumeric and underscore)
- `owner_name` must exist in the `users` table as a `username`
- `currency` is optional and defaults to "SAR" if not provided

**Response:** `201 Created`
```json
{
  "id": 1,
  "owner_name": "ahmed_ali",
  "currency": "SAR",
  "balance": 0,
  "balance_formatted": "0.00 SAR"
}
```

**Note:** `owner_name` must be a valid username that exists in the users table.

#### Get Wallet

**GET** `/wallets/{id}`

Retrieves wallet details including current balance.

**Response:** `200 OK`
```json
{
  "id": 1,
  "owner_name": "Ahmed Ali",
  "currency": "SAR",
  "balance": 10050,
  "balance_formatted": "100.50 SAR"
}
```

#### List Wallets

**GET** `/wallets?owner_name=Ahmed&currency=SAR`

Lists all wallets with optional filtering.

**Query Parameters:**
- `owner_name` (optional): Filter by owner name
- `currency` (optional): Filter by currency

**Response:** `200 OK`
```json
[
  {
    "id": 1,
    "owner_name": "Ahmed Ali",
    "currency": "SAR",
    "balance": 10050,
    "balance_formatted": "100.50 SAR"
  }
]
```

#### Get Wallet Balance

**GET** `/wallets/{id}/balance`

Returns the current balance of a wallet.

**Response:** `200 OK`
```json
{
  "id": 1,
  "owner_name": "Ahmed Ali",
  "currency": "SAR",
  "balance": 10050,
  "balance_formatted": "100.50 SAR"
}
```

### Deposits & Withdrawals

#### Deposit

**POST** `/wallets/{id}/deposit`

**Headers:**
```
Idempotency-Key: 550e8400-e29b-41d4-a716-446655440000
```

**Request Body:**
```json
{
  "amount": 10000
}
```

**Note:** Amount is in minor units (halalas for SAR). 10000 = 100.00 SAR

**Response:** `200 OK`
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

#### Withdraw

**POST** `/wallets/{id}/withdraw`

**Headers:**
```
Idempotency-Key: 550e8400-e29b-41d4-a716-446655440000
```

**Request Body:**
```json
{
  "amount": 5000
}
```

**Response:** `200 OK`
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

**Error Response:** `409 Conflict` (Insufficient funds)
```json
{
  "error": "Insufficient funds"
}
```

### Transfers

#### Transfer Between Wallets

**POST** `/transfers`

**Headers:**
```
Idempotency-Key: 550e8400-e29b-41d4-a716-446655440000
```

**Request Body:**
```json
{
  "from_wallet_id": 1,
  "to_wallet_id": 2,
  "amount": 3000
}
```

**Response:** `200 OK`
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
- `422 Unprocessable Entity`: Self-transfer, currency mismatch, or invalid request
- `409 Conflict`: Insufficient funds

### Transaction History

#### Get Transaction History

**GET** `/wallets/{id}/transactions?type=deposit&date_from=2025-12-01&page=1&limit=15`

Retrieves transaction history for a wallet with filtering and pagination.

**Query Parameters:**
- `type` (optional): Filter by type (`deposit`, `withdraw`, `transfer`)
- `date_from` (optional): Filter transactions from this date (YYYY-MM-DD)
- `date_to` (optional): Filter transactions until this date (YYYY-MM-DD)
- `page` (optional): Page number (default: 1)
- `limit` (optional): Items per page (default: 15)

**Response:** `200 OK`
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

## Money Format

All monetary values are handled as integers in minor units:

- **SAR (Saudi Riyal)**: 1 riyal = 100 halalas (2 decimal places)
- **Example**: 100.50 SAR is stored as `10050` (integer)
- **API Response**: Includes both `amount` (integer) and `amount_formatted` (string)

## Idempotency

All deposit, withdrawal, and transfer operations require an `Idempotency-Key` header (UUID format). If the same key is used twice, the second request returns the existing transaction without creating a duplicate.

**Example:**
```bash
curl -X POST http://localhost:8000/api/wallets/1/deposit \
  -H "Idempotency-Key: 550e8400-e29b-41d4-a716-446655440000" \
  -H "Content-Type: application/json" \
  -d '{"amount": 10000}'
```

## Business Rules

1. **No Negative Balances**: Withdrawals and transfers are rejected if insufficient funds
2. **No Zero/Negative Amounts**: All amounts must be positive integers
3. **Atomic Transfers**: Transfers use double-entry accounting (debit + credit)
4. **Same Currency Only**: Transfers only allowed between wallets with the same currency
5. **No Self-Transfers**: A wallet cannot transfer to itself
6. **Idempotency**: Same idempotency key cannot create duplicate transactions
7. **Integer Storage**: All amounts stored as integers (no floating-point operations)

## Internationalization (i18n)

The API supports multiple languages for error messages and validation messages. Currently supported languages:
- **English (en)** - Default
- **Arabic (ar)**

### Setting Language

The API automatically detects the language from the request headers. You can set the language in two ways:

1. **Using Accept-Language Header** (Recommended):
```bash
curl -X GET http://localhost:8000/api/wallets/1 \
  -H "Accept-Language: ar-SA,ar;q=0.9"
```

2. **Using Custom X-Locale Header**:
```bash
curl -X GET http://localhost:8000/api/wallets/1 \
  -H "X-Locale: ar"
```

### Example Responses

**English (default):**
```json
{
  "error": "Insufficient funds"
}
```

**Arabic:**
```json
{
  "error": "رصيد غير كافٍ"
}
```

All error messages, validation messages, and API responses use the translation system based on the detected locale.

## Testing

Run the test suite:

```bash
php artisan test
```

### Test Coverage

- Unit tests for Value Objects (Money, Currency)
- Unit tests for Use Cases (Deposit, Withdraw, Transfer)
- Tests for idempotency behavior
- Tests for insufficient funds scenarios
- Tests for validation and business rules

All tests use database transactions for isolation.

## Database Schema

### wallets
- `id` (bigint, primary key)
- `owner_name` (string, indexed)
- `currency` (string(3), indexed, ISO 4217)
- `balance` (bigint, default 0) - in minor units
- `created_at`, `updated_at`

### transactions
- `id` (bigint, primary key)
- `type` (enum: deposit, withdraw, transfer)
- `wallet_id` (bigint, foreign key, indexed)
- `related_wallet_id` (bigint, nullable, foreign key)
- `amount` (bigint) - in minor units
- `debit_credit` (enum: debit, credit)
- `idempotency_key_id` (bigint, foreign key, indexed)
- `created_at` (indexed)

### idempotency_keys
- `id` (bigint, primary key)
- `key` (string, unique, indexed) - UUID
- `wallet_id` (bigint, nullable, foreign key)
- `amount` (bigint)
- `type` (enum: deposit, withdraw, transfer)
- `processed_at` (timestamp, nullable)
- `created_at`

## Architecture Explanation

### Domain Layer
Contains pure business logic with no framework dependencies:
- **Entities**: Domain models (Wallet, Transaction)
- **Value Objects**: Immutable objects (Money, Currency, IdempotencyKey)
- **Exceptions**: Domain-specific exceptions
- **Repository Interfaces**: Contracts for data access

### Application Layer
Orchestrates business logic:
- **Use Cases**: Single-purpose business operations
- **DTOs**: Data transfer objects for API responses
- **Services**: Cross-cutting concerns (MoneyFormatter, TransactionManager)

### Infrastructure Layer
Framework-specific implementations:
- **Eloquent Models**: Database models (thin, no business logic)
- **Repository Implementations**: Concrete implementations of repository interfaces

### HTTP Layer
Handles HTTP concerns:
- **Controllers**: Thin controllers that delegate to use cases
- **Form Requests**: Request validation
- **API Resources**: Response formatting

## Postman Collection

A Postman collection is available in `postman_collection.json` with all endpoints pre-configured.

## License

MIT License
