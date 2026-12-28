<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class AuthController extends Controller
{
    public function register(RegisterRequest $request): JsonResponse
    {
        return DB::transaction(function () use ($request): JsonResponse {
            $user = User::create($request->validated());

            return $this->tokenResponse($user, 201);
        });
    }

    public function login(LoginRequest $request): JsonResponse
    {
        $guard = Auth::guard('web');
        if (! $guard->once($request->validated())) {
            throw new AuthenticationException(__('auth.failed'));
        }

        return $this->tokenResponse($guard->user());
    }

    public function me(Request $request): UserResource
    {
        return new UserResource($request->user());
    }

    public function logout(Request $request): Response
    {
        $request->user()->currentAccessToken()->delete();

        return response()->noContent();
    }

    private function tokenResponse(User $user, int $status = 200): JsonResponse
    {
        $token = $user->createToken('api');

        return (new UserResource($user))->additional([
            'token' => $token->plainTextToken,
            'token_type' => 'Bearer',
        ])->response()->setStatusCode($status);
    }
}
