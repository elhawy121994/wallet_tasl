<?php

namespace Tests\Unit\Application\UseCases;

use App\Application\DTOs\TransferDTO;
use App\Application\Services\DatabaseTransactionManager;
use App\Application\Services\MoneyFormatter;
use App\Application\UseCases\TransferUseCase;
use App\Domain\Entities\Wallet;
use App\Domain\Exceptions\CurrencyMismatchException;
use App\Domain\Exceptions\InsufficientFundsException;
use App\Domain\Exceptions\SelfTransferException;
use App\Domain\Repositories\IdempotencyKeyRepositoryInterface;
use App\Domain\Repositories\TransactionRepositoryInterface;
use App\Domain\Repositories\WalletRepositoryInterface;
use App\Domain\ValueObjects\Currency;
use App\Domain\ValueObjects\IdempotencyKey;
use App\Domain\ValueObjects\Money;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class TransferUseCaseTest extends TestCase
{
    use RefreshDatabase;

    private TransferUseCase $useCase;
    private WalletRepositoryInterface $walletRepository;
    private TransactionRepositoryInterface $transactionRepository;
    private IdempotencyKeyRepositoryInterface $idempotencyKeyRepository;

    protected function setUp(): void
    {
        parent::setUp();

        $this->walletRepository = $this->app->make(WalletRepositoryInterface::class);
        $this->transactionRepository = $this->app->make(TransactionRepositoryInterface::class);
        $this->idempotencyKeyRepository = $this->app->make(IdempotencyKeyRepositoryInterface::class);
        $this->useCase = new TransferUseCase(
            $this->walletRepository,
            $this->transactionRepository,
            $this->idempotencyKeyRepository,
            new DatabaseTransactionManager(),
            new MoneyFormatter(),
            $this->app->make(\App\Application\Services\ClockInterface::class)
        );
    }

    public function test_successful_transfer(): void
    {
        $fromWallet = new Wallet(
            id: null,
            ownerName: 'Sender',
            currency: Currency::sar(),
            balance: new Money(10000) // 100.00 SAR
        );
        $savedFromWallet = $this->walletRepository->save($fromWallet);

        $toWallet = new Wallet(
            id: null,
            ownerName: 'Receiver',
            currency: Currency::sar(),
            balance: new Money(5000) // 50.00 SAR
        );
        $savedToWallet = $this->walletRepository->save($toWallet);

        $idempotencyKey = new IdempotencyKey('550e8400-e29b-41d4-a716-446655440000');
        $result = $this->useCase->execute($savedFromWallet->id, $savedToWallet->id, 3000, $idempotencyKey);

        $this->assertInstanceOf(TransferDTO::class, $result);
        $this->assertEquals('transfer', $result->debitTransaction->type);
        $this->assertEquals('transfer', $result->creditTransaction->type);
        $this->assertEquals(3000, $result->debitTransaction->amount);
        $this->assertEquals(3000, $result->creditTransaction->amount);

        $updatedFromWallet = $this->walletRepository->find($savedFromWallet->id);
        $updatedToWallet = $this->walletRepository->find($savedToWallet->id);

        $this->assertEquals(7000, $updatedFromWallet->balance->amount); // 70.00 SAR
        $this->assertEquals(8000, $updatedToWallet->balance->amount); // 80.00 SAR
    }

    public function test_rejects_insufficient_funds(): void
    {
        $fromWallet = new Wallet(
            id: null,
            ownerName: 'Sender',
            currency: Currency::sar(),
            balance: new Money(10000)
        );
        $savedFromWallet = $this->walletRepository->save($fromWallet);

        $toWallet = new Wallet(
            id: null,
            ownerName: 'Receiver',
            currency: Currency::sar(),
            balance: new Money(5000)
        );
        $savedToWallet = $this->walletRepository->save($toWallet);

        $idempotencyKey = new IdempotencyKey('550e8400-e29b-41d4-a716-446655440000');

        $this->expectException(InsufficientFundsException::class);
        $this->useCase->execute($savedFromWallet->id, $savedToWallet->id, 15000, $idempotencyKey);
    }

    public function test_rejects_self_transfer(): void
    {
        $wallet = new Wallet(
            id: null,
            ownerName: 'User',
            currency: Currency::sar(),
            balance: new Money(10000)
        );
        $savedWallet = $this->walletRepository->save($wallet);

        $idempotencyKey = new IdempotencyKey('550e8400-e29b-41d4-a716-446655440000');

        $this->expectException(SelfTransferException::class);
        $this->useCase->execute($savedWallet->id, $savedWallet->id, 1000, $idempotencyKey);
    }

    public function test_rejects_currency_mismatch(): void
    {
        $fromWallet = new Wallet(
            id: null,
            ownerName: 'Sender',
            currency: new Currency('SAR'),
            balance: new Money(10000)
        );
        $savedFromWallet = $this->walletRepository->save($fromWallet);

        $toWallet = new Wallet(
            id: null,
            ownerName: 'Receiver',
            currency: new Currency('USD'),
            balance: new Money(5000)
        );
        $savedToWallet = $this->walletRepository->save($toWallet);

        $idempotencyKey = new IdempotencyKey('550e8400-e29b-41d4-a716-446655440000');

        $this->expectException(CurrencyMismatchException::class);
        $this->useCase->execute($savedFromWallet->id, $savedToWallet->id, 1000, $idempotencyKey);
    }

    public function test_idempotency_returns_existing_transfer(): void
    {
        $fromWallet = new Wallet(
            id: null,
            ownerName: 'Sender',
            currency: Currency::sar(),
            balance: new Money(10000)
        );
        $savedFromWallet = $this->walletRepository->save($fromWallet);

        $toWallet = new Wallet(
            id: null,
            ownerName: 'Receiver',
            currency: Currency::sar(),
            balance: new Money(5000)
        );
        $savedToWallet = $this->walletRepository->save($toWallet);

        $idempotencyKey = new IdempotencyKey('550e8400-e29b-41d4-a716-446655440000');

        // First transfer
        $firstResult = $this->useCase->execute($savedFromWallet->id, $savedToWallet->id, 3000, $idempotencyKey);

        // Second transfer with same key
        $secondResult = $this->useCase->execute($savedFromWallet->id, $savedToWallet->id, 3000, $idempotencyKey);

        $this->assertEquals($firstResult->debitTransaction->id, $secondResult->debitTransaction->id);
        $this->assertEquals($firstResult->creditTransaction->id, $secondResult->creditTransaction->id);

        // Balances should only be changed once
        $updatedFromWallet = $this->walletRepository->find($savedFromWallet->id);
        $updatedToWallet = $this->walletRepository->find($savedToWallet->id);

        $this->assertEquals(7000, $updatedFromWallet->balance->amount);
        $this->assertEquals(8000, $updatedToWallet->balance->amount);
    }
}



