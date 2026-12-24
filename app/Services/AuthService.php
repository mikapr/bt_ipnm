<?php

namespace App\Services;

use App\Jobs\SendVerificationCode;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthService
{
    public function sendCode(string $phone): void
    {
        SendVerificationCode::dispatch($phone);
    }

    public function registerAdmin(array $data): array
    {
        try {
            $admin = User::create([
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'phone' => $data['phone'],
                'business_name' => $data['business_name'] ?? null,
                'role' => 'admin',
                'slug' => Str::lower(Str::random(12)),
            ]);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['phone' => 'Этот телефон уже зарегистрирован.']);
        }

        return $this->credentials($admin);
    }

    public function login(array $data): array
    {
        $user = User::where('phone', $data['phone'])->first();
        if (! $user) {
            throw ValidationException::withMessages(['phone' => 'Пользователь с таким телефоном не найден.']);
        }

        return $this->credentials($user);
    }

    public function logout(User $user): void
    {
        $user->currentAccessToken()->delete();
    }

    private function credentials(User $user): array
    {
        return ['token' => $user->createToken('web', ['*'], now()->addDays(7))->plainTextToken, 'user' => $user];
    }
}
