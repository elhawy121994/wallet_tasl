<?php

namespace App\Http\Controllers;

use App\Application\UseCases\CreateUserUseCase;
use App\Http\Requests\CreateUserRequest;
use Illuminate\Http\JsonResponse;

final class UserController extends Controller
{
    public function __construct(
        private CreateUserUseCase $createUserUseCase
    ) {
    }

    public function store(CreateUserRequest $request): JsonResponse
    {
        try {
            $user = $this->createUserUseCase->execute(
                $request->input('name'),
                $request->input('email'),
                $request->input('username'),
                $request->input('password'),
                $request->input('national_id')
            );

            return response()->json([
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'username' => $user->username,
                'national_id' => $user->nationalId,
                'created_at' => $user->createdAt,
            ], 201);
        } catch (\DomainException $e) {
            $message = match ($e->getMessage()) {
                'Username already exists' => __('messages.validation.username_exists'),
                'Email already exists' => __('messages.validation.email_exists'),
                'National ID already exists' => __('messages.validation.national_id_exists'),
                default => __('messages.error.server_error'),
            };

            return response()->json([
                'error' => $message
            ], 409);
        } catch (\Exception $e) {
            return response()->json([
                'error' => __('messages.error.server_error')
            ], 500);
        }
    }
}
