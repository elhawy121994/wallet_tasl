<?php

namespace App\Application\UseCases;

use App\Application\DTOs\WalletDTO;
use App\Application\Services\MoneyFormatter;
use App\Domain\Repositories\WalletRepositoryInterface;

final class GetWalletBalanceUseCase
{
    public function __construct(
        private WalletRepositoryInterface $walletRepository,
        private MoneyFormatter $moneyFormatter
    ) {
    }

    public function execute(int $id): ?WalletDTO
    {
        $wallet = $this->walletRepository->find($id);

        if (!$wallet) {
            return null;
        }

        return new WalletDTO(
            id: $wallet->id,
            ownerName: $wallet->ownerName,
            currency: $wallet->currency->code,
            balance: $wallet->balance->amount,
            balanceFormatted: $this->moneyFormatter->format(
                $wallet->balance->amount,
                $wallet->currency->code
            )
        );
    }
}



