<?php

namespace Tests\Unit\Application\UseCases;

use App\Application\DTOs\TransactionDTO;
use App\Application\Services\MoneyFormatter;
use App\Application\UseCases\WithdrawUseCase;
use App\Domain\Entities\Wallet;
use App\Domain\Exceptions\InsufficientFundsException;
use App\Domain\Exceptions\InvalidAmountException;
use App\Domain\Repositories\IdempotencyKeyRepositoryInterface;
use App\Domain\Repositories\TransactionRepositoryInterface;
use App\Domain\Repositories\WalletRepositoryInterface;
use App\Domain\ValueObjects\Currency;
use App\Domain\ValueObjects\IdempotencyKey;
use App\Domain\ValueObjects\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class WithdrawUseCaseTest extends TestCase
{
    use RefreshDatabase;

    private WithdrawUseCase $useCase;
    private WalletRepositoryInterface $walletRepository;
    private TransactionRepositoryInterface $transactionRepository;
    private IdempotencyKeyRepositoryInterface $idempotencyKeyRepository;

    protected function setUp(): void
    {
        parent::setUp();

        $this->walletRepository = $this->app->make(WalletRepositoryInterface::class);
        $this->transactionRepository = $this->app->make(TransactionRepositoryInterface::class);
        $this->idempotencyKeyRepository = $this->app->make(IdempotencyKeyRepositoryInterface::class);
        $this->useCase = new WithdrawUseCase(
            $this->walletRepository,
            $this->transactionRepository,
            $this->idempotencyKeyRepository,
            new MoneyFormatter(),
            $this->app->make(\App\Application\Services\ClockInterface::class)
        );
    }

    public function test_successful_withdrawal(): void
    {
        $wallet = new Wallet(
            id: null,
            ownerName: 'Test User',
            currency: Currency::sar(),
            balance: new Money(10000) // 100.00 SAR
        );
        $savedWallet = $this->walletRepository->save($wallet);

        $idempotencyKey = new IdempotencyKey('550e8400-e29b-41d4-a716-446655440000');
        $result = $this->useCase->execute($savedWallet->id, 5000, $idempotencyKey);

        $this->assertInstanceOf(TransactionDTO::class, $result);
        $this->assertEquals('withdraw', $result->type);
        $this->assertEquals(5000, $result->amount);
        $this->assertEquals($savedWallet->id, $result->walletId);

        $updatedWallet = $this->walletRepository->find($savedWallet->id);
        $this->assertEquals(5000, $updatedWallet->balance->amount); // 50.00 SAR
    }

    public function test_rejects_insufficient_funds(): void
    {
        $wallet = new Wallet(
            id: null,
            ownerName: 'Test User',
            currency: Currency::sar(),
            balance: new Money(10000) // 100.00 SAR
        );
        $savedWallet = $this->walletRepository->save($wallet);

        $idempotencyKey = new IdempotencyKey('550e8400-e29b-41d4-a716-446655440000');

        $this->expectException(InsufficientFundsException::class);
        $this->useCase->execute($savedWallet->id, 15000, $idempotencyKey);
    }

    public function test_idempotency_returns_existing_transaction(): void
    {
        $wallet = new Wallet(
            id: null,
            ownerName: 'Test User',
            currency: Currency::sar(),
            balance: new Money(10000)
        );
        $savedWallet = $this->walletRepository->save($wallet);

        $idempotencyKey = new IdempotencyKey('550e8400-e29b-41d4-a716-446655440000');

        // First withdrawal
        $firstResult = $this->useCase->execute($savedWallet->id, 5000, $idempotencyKey);

        // Second withdrawal with same key
        $secondResult = $this->useCase->execute($savedWallet->id, 5000, $idempotencyKey);

        $this->assertEquals($firstResult->id, $secondResult->id);
        $this->assertEquals($firstResult->amount, $secondResult->amount);

        // Balance should only be decreased once
        $updatedWallet = $this->walletRepository->find($savedWallet->id);
        $this->assertEquals(5000, $updatedWallet->balance->amount);
    }

    public function test_rejects_zero_amount(): void
    {
        $wallet = new Wallet(
            id: null,
            ownerName: 'Test User',
            currency: Currency::sar(),
            balance: new Money(10000)
        );
        $savedWallet = $this->walletRepository->save($wallet);

        $idempotencyKey = new IdempotencyKey('550e8400-e29b-41d4-a716-446655440000');

        // Use Case should reject zero amount (even though Money accepts 0 for balance)
        $this->expectException(InvalidAmountException::class);
        $this->expectExceptionMessage('Amount must be a positive integer');
        $this->useCase->execute($savedWallet->id, 0, $idempotencyKey);
    }
}



