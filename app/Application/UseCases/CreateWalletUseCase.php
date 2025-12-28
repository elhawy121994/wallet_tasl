<?php

namespace App\Application\UseCases;

use App\Application\DTOs\WalletDTO;
use App\Application\Services\MoneyFormatter;
use App\Domain\Entities\Wallet;
use App\Domain\Repositories\WalletRepositoryInterface;
use App\Domain\ValueObjects\Currency;
use App\Domain\ValueObjects\Money;

final class CreateWalletUseCase
{
    public function __construct(
        private WalletRepositoryInterface $walletRepository,
        private MoneyFormatter $moneyFormatter
    ) {
    }

    public function execute(string $ownerName, ?string $currency = null): WalletDTO
    {
        $currencyCode = $currency ?? 'SAR';
        $currencyValueObject = new Currency($currencyCode);

        // Trim owner_name (username should not have spaces, but trim just in case)
        $trimmedOwnerName = trim($ownerName);

        // Check if wallet already exists for this username and currency
        $existingWallet = $this->walletRepository->findByOwnerAndCurrency($trimmedOwnerName, $currencyValueObject);
        if ($existingWallet) {
            throw new \DomainException('Wallet already exists for this username and currency');
        }

        $wallet = new Wallet(
            id: null,
            ownerName: $trimmedOwnerName,
            currency: $currencyValueObject,
            balance: new Money(0)
        );

        $savedWallet = $this->walletRepository->save($wallet);

        return new WalletDTO(
            id: $savedWallet->id,
            ownerName: $savedWallet->ownerName,
            currency: $savedWallet->currency->code,
            balance: $savedWallet->balance->amount,
            balanceFormatted: $this->moneyFormatter->format(
                $savedWallet->balance->amount,
                $savedWallet->currency->code
            )
        );
    }
}



