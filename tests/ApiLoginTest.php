<?php

namespace Tests;

use App\Models\Enums\UserState;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

/**
 * Login de la API para el primer arranque del cliente ACARS.
 *
 * POST /api/auth/login {login|email|pilot_id, password} -> {api_key, created, user}
 * Solo ACTIVE/ON_LEAVE; si el piloto no tiene api_key se genera; si la tiene, se
 * devuelve la misma.
 */
final class ApiLoginTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->addData('base');
    }

    private function user(array $attrs = []): User
    {
        return User::factory()->create(array_merge([
            'password' => Hash::make('secret'),
            'state'    => UserState::ACTIVE,
        ], $attrs));
    }

    public function test_it_returns_the_existing_api_key(): void
    {
        $user = $this->user(['api_key' => 'clave-existente']);

        $response = $this->postJson('/api/auth/login', [
            'login'    => $user->email,
            'password' => 'secret',
        ]);

        $response->assertStatus(200)
            ->assertJsonPath('api_key', 'clave-existente')
            ->assertJsonPath('created', false)
            ->assertJsonPath('user.id', $user->id);

        $this->assertSame('clave-existente', $user->fresh()->api_key);
    }

    public function test_it_creates_the_api_key_when_missing(): void
    {
        $user = $this->user(['api_key' => null]);

        $response = $this->postJson('/api/auth/login', [
            'login'    => $user->pilot_id,
            'password' => 'secret',
        ]);

        $response->assertStatus(200)->assertJsonPath('created', true);

        $key = $response->json('api_key');
        $this->assertIsString($key);
        $this->assertSame(40, strlen($key));
        $this->assertSame($key, $user->fresh()->api_key);
    }

    public function test_wrong_password_is_rejected_and_does_not_create_a_key(): void
    {
        $user = $this->user(['api_key' => null]);

        $this->postJson('/api/auth/login', [
            'login'    => $user->email,
            'password' => 'incorrecta',
        ])->assertStatus(401);

        $this->assertNull($user->fresh()->api_key);
    }

    public function test_inactive_user_is_rejected(): void
    {
        $user = $this->user(['state' => UserState::SUSPENDED]);

        $this->postJson('/api/auth/login', [
            'login'    => $user->email,
            'password' => 'secret',
        ])->assertStatus(403);
    }

    public function test_it_accepts_the_airline_ident_format(): void
    {
        $user = $this->user(['api_key' => null, 'pilot_id' => '17']);

        $this->postJson('/api/auth/login', [
            'login'    => 'VHR017',
            'password' => 'secret',
        ])->assertStatus(200)->assertJsonPath('created', true);
    }

    public function test_repeated_failures_are_blocked(): void
    {
        $user = $this->user();

        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/api/auth/login', [
                'login'    => $user->email,
                'password' => 'mala-'.$i,
            ])->assertStatus(401);
        }

        $this->postJson('/api/auth/login', [
            'login'    => $user->email,
            'password' => 'secret',
        ])->assertStatus(429);
    }
}
