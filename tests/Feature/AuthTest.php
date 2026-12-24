<?php

namespace Tests\Feature;

use App\Jobs\SendVerificationCode;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_register_and_login_by_phone(): void
    {
        $response = $this->postJson('/api/auth/admin/register', [
            'first_name' => 'Иван',
            'last_name' => 'Петров',
            'phone' => '+79990000001',
            'business_name' => 'Стрижка',
            'code' => '0000',
        ]);

        $response->assertCreated()->assertJsonPath('user.role', 'admin');
        $this->assertNotEmpty($response->json('token'));
        $this->assertNotEmpty($response->json('user.slug'));

        $this->postJson('/api/auth/login', ['phone' => '+79990000001', 'code' => '0000'])
            ->assertOk()->assertJsonStructure(['token', 'user']);
    }

    public function test_wrong_confirmation_code_is_rejected(): void
    {
        $this->postJson('/api/auth/admin/register', [
            'first_name' => 'Иван', 'last_name' => 'Петров',
            'phone' => '+79990000001', 'code' => '1234',
        ])->assertUnprocessable()->assertJsonValidationErrors('code');
    }

    public function test_sending_code_is_queued_without_sms_gateway(): void
    {
        Queue::fake();
        $this->postJson('/api/auth/code', ['phone' => '+79990000001'])->assertOk();
        Queue::assertPushed(SendVerificationCode::class, fn ($job) => $job->phone === '+79990000001' && $job->code === '0000');
    }

    public function test_phone_is_normalized_and_invalid_phone_is_rejected(): void
    {
        $this->postJson('/api/auth/admin/register', [
            'first_name' => 'Иван', 'last_name' => 'Петров',
            'phone' => '8 (999) 000-00-02', 'code' => '0000',
        ])->assertCreated()->assertJsonPath('user.phone', '+79990000002');

        $this->postJson('/api/auth/code', ['phone' => '123'])->assertUnprocessable();
    }

    public function test_code_requests_are_rate_limited(): void
    {
        Queue::fake();
        foreach (range(1, 5) as $attempt) {
            $this->postJson('/api/auth/code', ['phone' => '+79990000001'])->assertOk();
        }
        $this->postJson('/api/auth/code', ['phone' => '+79990000001'])->assertTooManyRequests();
    }

    public function test_logout_revokes_current_token(): void
    {
        $token = $this->postJson('/api/auth/admin/register', [
            'first_name' => 'Иван', 'last_name' => 'Петров',
            'phone' => '+79990000001', 'code' => '0000',
        ])->json('token');

        $this->assertDatabaseHas('personal_access_tokens', ['tokenable_id' => 1]);
        $this->postJson('/api/logout', [], ['Authorization' => 'Bearer '.$token])->assertOk();
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_protected_routes_require_token(): void
    {
        $this->getJson('/api/client/appointments')->assertUnauthorized();
        $this->putJson('/api/admin/schedule')->assertUnauthorized();
    }
}
