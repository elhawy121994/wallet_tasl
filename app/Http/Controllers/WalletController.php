<?php

namespace App\Http\Controllers;

use App\Application\DTOs\TransactionDTO;
use App\Application\DTOs\WalletDTO;
use App\Application\Services\IdempotencyKeyValidator;
use App\Application\UseCases\CreateWalletUseCase;
use App\Application\UseCases\DepositUseCase;
use App\Application\UseCases\GetTransactionHistoryUseCase;
use App\Application\UseCases\GetWalletBalanceUseCase;
use App\Application\UseCases\GetWalletUseCase;
use App\Application\UseCases\ListWalletsUseCase;
use App\Application\UseCases\WithdrawUseCase;
use App\Domain\Exceptions\CurrencyMismatchException;
use App\Domain\Exceptions\InsufficientFundsException;
use App\Domain\Exceptions\InvalidAmountException;
use App\Http\Requests\CreateWalletRequest;
use App\Http\Requests\DepositRequest;
use App\Http\Requests\WithdrawRequest;
use App\Http\Resources\TransactionResource;
use App\Http\Resources\WalletResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use InvalidArgumentException;

final class WalletController extends Controller
{
    public function __construct(
        private CreateWalletUseCase $createWalletUseCase,
        private GetWalletUseCase $getWalletUseCase,
        private ListWalletsUseCase $listWalletsUseCase,
        private GetWalletBalanceUseCase $getWalletBalanceUseCase,
        private DepositUseCase $depositUseCase,
        private WithdrawUseCase $withdrawUseCase,
        private GetTransactionHistoryUseCase $getTransactionHistoryUseCase,
        private IdempotencyKeyValidator $idempotencyKeyValidator
    ) {
    }

    public function store(CreateWalletRequest $request): JsonResponse
    {
        try {
            $wallet = $this->createWalletUseCase->execute(
                $request->input('owner_name'),
                $request->input('currency')
            );

            return (new WalletResource($wallet))
                ->response()
                ->setStatusCode(201);
        } catch (\DomainException $e) {
            return response()->json([
                'error' => __('messages.validation.wallet_already_exists_for_owner')
            ], 409);
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'error' => __('messages.error.invalid_currency')
            ], 422);
        }
    }

    public function show(int $id): JsonResponse
    {
        $wallet = $this->getWalletUseCase->execute($id);

        if (!$wallet) {
            return response()->json([
                'error' => __('messages.error.wallet_not_found')
            ], 404);
        }

        return (new WalletResource($wallet))->response();
    }

    public function index(Request $request): JsonResponse
    {
        $filters = [];
        if ($request->has('owner_name')) {
            $filters['owner_name'] = $request->input('owner_name');
        }
        if ($request->has('currency')) {
            $filters['currency'] = $request->input('currency');
        }
        if ($request->has('page')) {
            $filters['page'] = (int) $request->input('page');
        }
        if ($request->has('limit')) {
            $filters['limit'] = (int) $request->input('limit');
        }

        $result = $this->listWalletsUseCase->execute($filters);

        return response()->json([
            'data' => WalletResource::collection($result['data'])->resolve(),
            'pagination' => [
                'total' => $result['total'],
                'page' => $result['page'],
                'limit' => $result['limit'],
                'total_pages' => $result['total_pages'],
            ]
        ]);
    }

    public function balance(int $id): JsonResponse
    {
        $wallet = $this->getWalletBalanceUseCase->execute($id);

        if (!$wallet) {
            return response()->json([
                'error' => __('messages.error.wallet_not_found')
            ], 404);
        }

        return (new WalletResource($wallet))->response();
    }

    public function deposit(int $id, DepositRequest $request): JsonResponse
    {
        try {
            $idempotencyKeyValue = $request->header('Idempotency-Key');
            // Handle case where header might be array or null
            if (is_array($idempotencyKeyValue)) {
                $idempotencyKeyValue = $idempotencyKeyValue[0] ?? '';
            }
            $idempotencyKey = $this->idempotencyKeyValidator->validate($idempotencyKeyValue ?? '');

            $transaction = $this->depositUseCase->execute($id, $request->input('amount'), $idempotencyKey);

            return (new TransactionResource($transaction))->response();
        } catch (InvalidArgumentException $e) {
            $message = match (true) {
                str_contains($e->getMessage(), 'required') => __('messages.error.idempotency_key_required'),
                str_contains($e->getMessage(), 'Invalid idempotency') => __('messages.error.invalid_idempotency_key'),
                default => __('messages.error.wallet_not_found'),
            };

            $statusCode = str_contains($e->getMessage(), 'required') ? 400 : 422;

            return response()->json([
                'error' => $message
            ], $statusCode);
        } catch (InvalidAmountException $e) {
            return response()->json([
                'error' => __('messages.error.invalid_amount')
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'error' => __('messages.error.server_error')
            ], 400);
        }
    }

    public function withdraw(int $id, WithdrawRequest $request): JsonResponse
    {
        try {
            $idempotencyKeyValue = $request->header('Idempotency-Key');
            // Handle case where header might be array or null
            if (is_array($idempotencyKeyValue)) {
                $idempotencyKeyValue = $idempotencyKeyValue[0] ?? '';
            }
            $idempotencyKey = $this->idempotencyKeyValidator->validate($idempotencyKeyValue ?? '');

            $transaction = $this->withdrawUseCase->execute($id, $request->input('amount'), $idempotencyKey);

            return (new TransactionResource($transaction))->response();
        } catch (InsufficientFundsException $e) {
            return response()->json([
                'error' => __('messages.error.insufficient_funds')
            ], 409);
        } catch (InvalidArgumentException $e) {
            $message = match (true) {
                str_contains($e->getMessage(), 'required') => __('messages.error.idempotency_key_required'),
                str_contains($e->getMessage(), 'Invalid idempotency') => __('messages.error.invalid_idempotency_key'),
                default => __('messages.error.wallet_not_found'),
            };

            $statusCode = str_contains($e->getMessage(), 'required') ? 400 : 422;

            return response()->json([
                'error' => $message
            ], $statusCode);
        } catch (InvalidAmountException $e) {
            return response()->json([
                'error' => __('messages.error.invalid_amount')
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'error' => __('messages.error.server_error')
            ], 400);
        }
    }

    public function transactions(int $id, Request $request): AnonymousResourceCollection
    {
        $filters = [];
        if ($request->has('type')) {
            $filters['type'] = $request->input('type');
        }
        if ($request->has('date_from')) {
            $filters['date_from'] = $request->input('date_from');
        }
        if ($request->has('date_to')) {
            $filters['date_to'] = $request->input('date_to');
        }
        if ($request->has('page')) {
            $filters['page'] = (int) $request->input('page');
        }
        if ($request->has('limit')) {
            $filters['limit'] = (int) $request->input('limit');
        }

        $transactions = $this->getTransactionHistoryUseCase->execute($id, $filters);

        return TransactionResource::collection($transactions);
    }
}

