<?php

namespace App\Http\Controllers;

use App\Application\Services\IdempotencyKeyValidator;
use App\Application\UseCases\TransferUseCase;
use App\Domain\Exceptions\CurrencyMismatchException;
use App\Domain\Exceptions\InsufficientFundsException;
use App\Domain\Exceptions\SelfTransferException;
use App\Http\Requests\TransferRequest;
use App\Http\Resources\TransactionResource;
use Illuminate\Http\JsonResponse;
use InvalidArgumentException;

final class TransactionController extends Controller
{
    public function __construct(
        private TransferUseCase $transferUseCase,
        private IdempotencyKeyValidator $idempotencyKeyValidator
    ) {
    }

    public function transfer(TransferRequest $request): JsonResponse
    {
        try {
            $idempotencyKeyValue = $request->header('Idempotency-Key');
            // Handle case where header might be array or null
            if (is_array($idempotencyKeyValue)) {
                $idempotencyKeyValue = $idempotencyKeyValue[0] ?? '';
            }
            $idempotencyKey = $this->idempotencyKeyValidator->validate($idempotencyKeyValue ?? '');

            $transfer = $this->transferUseCase->execute(
                $request->input('from_wallet_id'),
                $request->input('to_wallet_id'),
                $request->input('amount'),
                $idempotencyKey
            );

            return response()->json([
                'debit_transaction' => new TransactionResource($transfer->debitTransaction),
                'credit_transaction' => new TransactionResource($transfer->creditTransaction),
            ]);
        } catch (InvalidArgumentException $e) {
            $message = match ($e->getMessage()) {
                'Idempotency-Key header is required' => __('messages.error.idempotency_key_required'),
                'Invalid idempotency key format. Must be a valid UUID' => __('messages.error.invalid_idempotency_key'),
                default => __('messages.error.server_error'),
            };

            $statusCode = str_contains($e->getMessage(), 'required') ? 400 : 422;

            return response()->json([
                'error' => $message
            ], $statusCode);
        } catch (SelfTransferException $e) {
            return response()->json([
                'error' => __('messages.error.self_transfer')
            ], 422);
        } catch (CurrencyMismatchException $e) {
            return response()->json([
                'error' => __('messages.error.currency_mismatch')
            ], 422);
        } catch (InsufficientFundsException $e) {
            return response()->json([
                'error' => __('messages.error.insufficient_funds')
            ], 409);
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'error' => __('messages.error.wallet_not_found')
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'error' => __('messages.error.server_error')
            ], 400);
        }
    }
}

