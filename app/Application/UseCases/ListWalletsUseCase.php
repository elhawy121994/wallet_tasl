<?php

namespace App\Application\UseCases;

use App\Application\DTOs\WalletDTO;
use App\Application\Services\MoneyFormatter;
use App\Domain\Repositories\WalletRepositoryInterface;

final class ListWalletsUseCase
{
    private const DEFAULT_PAGE_SIZE = 15;

    public function __construct(
        private WalletRepositoryInterface $walletRepository,
        private MoneyFormatter $moneyFormatter
    ) {
    }

    /**
     * @return array{data: WalletDTO[], total: int, page: int, limit: int, total_pages: int}
     */
    public function execute(array $filters = []): array
    {
        $page = isset($filters['page']) ? (int) $filters['page'] : 1;
        $limit = isset($filters['limit']) ? (int) $filters['limit'] : self::DEFAULT_PAGE_SIZE;
        $offset = ($page - 1) * $limit;

        $queryFilters = [];
        if (isset($filters['owner_name'])) {
            $queryFilters['owner_name'] = $filters['owner_name'];
        }
        if (isset($filters['currency'])) {
            $queryFilters['currency'] = $filters['currency'];
        }

        $queryFilters['limit'] = $limit;
        $queryFilters['offset'] = $offset;

        $wallets = $this->walletRepository->findAll($queryFilters);
        $total = $this->walletRepository->count($queryFilters);
        $totalPages = (int) ceil($total / $limit);

        $walletDTOs = array_map(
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

        return [
            'data' => $walletDTOs,
            'total' => $total,
            'page' => $page,
            'limit' => $limit,
            'total_pages' => $totalPages,
        ];
    }
}



