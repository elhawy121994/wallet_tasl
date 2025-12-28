<?php

namespace App\Application\UseCases;

use App\Application\DTOs\TransactionDTO;
use App\Application\Services\MoneyFormatter;
use App\Domain\Repositories\TransactionRepositoryInterface;

final class GetTransactionHistoryUseCase
{
    private const DEFAULT_PAGE_SIZE = 15;

    public function __construct(
        private TransactionRepositoryInterface $transactionRepository,
        private MoneyFormatter $moneyFormatter
    ) {
    }

    /**
     * @return TransactionDTO[]
     */
    public function execute(int $walletId, array $filters = []): array
    {
        $page = $filters['page'] ?? 1;
        $limit = $filters['limit'] ?? self::DEFAULT_PAGE_SIZE;
        $offset = ($page - 1) * $limit;

        $queryFilters = [];
        if (isset($filters['type'])) {
            $queryFilters['type'] = $filters['type'];
        }
        if (isset($filters['date_from'])) {
            $queryFilters['date_from'] = $filters['date_from'];
        }
        if (isset($filters['date_to'])) {
            $queryFilters['date_to'] = $filters['date_to'];
        }
        $queryFilters['limit'] = $limit;
        $queryFilters['offset'] = $offset;

        $transactions = $this->transactionRepository->findByWallet($walletId, $queryFilters);

        return array_map(
            fn($transaction) => new TransactionDTO(
                id: $transaction->id,
                type: $transaction->type,
                amount: $transaction->amount->amount,
                amountFormatted: $this->moneyFormatter->format($transaction->amount->amount),
                walletId: $transaction->walletId,
                relatedWalletId: $transaction->relatedWalletId,
                createdAt: $transaction->createdAt->format('Y-m-d H:i:s')
            ),
            $transactions
        );
    }
}



