<?php

namespace App\Application\UseCases;

use App\Application\DTOs\WalletDTO;
use App\Application\Services\MoneyFormatter;
use App\Domain\Repositories\WalletRepositoryInterface;

final class ListWalletsUseCase
{
    public function __construct(
        private WalletRepositoryInterface $walletRepository,
        private MoneyFormatter $moneyFormatter
    ) {
    }

    /**
     * @return WalletDTO[]
     */
    public function execute(array $filters = []): array
    {
        $wallets = $this->walletRepository->findAll($filters);

        return array_map(
            fn($wallet) => new WalletDTO(
                id: $wallet->id,
                ownerName: $wallet->ownerName,
                currency: $wallet->currency->code,
                balance: $wallet->balance->amount,
                balanceFormatted: $this->moneyFormatter->format(
                    $wallet->balance->amount,
                    $wallet->currency->code
                )
            ),
            $wallets
        );
    }
}



