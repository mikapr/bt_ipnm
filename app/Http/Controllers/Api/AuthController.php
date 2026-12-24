<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterAdminRequest;
use App\Http\Requests\SendVerificationCodeRequest;
use App\Http\Resources\MessageResource;
use App\Http\Resources\UserResource;
use App\Services\AuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function code(SendVerificationCodeRequest $request, AuthService $service): MessageResource
    {
        $service->sendCode($request->validated('phone'));

        return new MessageResource('Код отправлен. Для прототипа используйте 0000.');
    }

    public function registerAdmin(RegisterAdminRequest $request, AuthService $service): JsonResponse
    {
        $credentials = $service->registerAdmin($request->validated());

        return response()->json([
            'token' => $credentials['token'],
            'user' => new UserResource($credentials['user']),
        ], 201);
    }

    public function login(LoginRequest $request, AuthService $service): JsonResponse
    {
        $credentials = $service->login($request->validated());

        return response()->json([
            'token' => $credentials['token'],
            'user' => new UserResource($credentials['user']),
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json(['user' => new UserResource($request->user()->load('schedule'))]);
    }

    public function logout(Request $request, AuthService $service): MessageResource
    {
        $service->logout($request->user());

        return new MessageResource('Вы вышли из аккаунта.');
    }
}
