<?php

namespace App\Http\Controllers\Api;

use App\Contracts\Controller;
use App\Models\Enums\UserState;
use App\Models\User;
use App\Support\Utils;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;

/**
 * Login de la API para el primer arranque de un cliente ACARS.
 *
 * El cliente pide usuario/contrasena UNA vez, recibe la api_key del piloto y a
 * partir de ahi usa `X-API-KEY` como el resto de la API. Si el piloto no tenia
 * api_key en su perfil se genera en ese momento; si ya tenia, se devuelve la
 * misma (no se rota: rotarla dejaria fuera a sus otros dispositivos).
 *
 * Solo cuentas ACTIVE u ON_LEAVE, igual que ApiAuth. Nunca se registra la
 * contrasena ni la clave en los logs.
 */
class AuthController extends Controller
{
    /** Intentos fallidos por usuario antes del bloqueo temporal. */
    private const MAX_FAILS = 10;

    /** Segundos que dura el bloqueo. */
    private const FAIL_TTL = 900;

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'password' => 'required|string',
            // string o numero: el cliente puede mandar el pilot_id como entero.
            'login'    => 'nullable|max:191',
            'email'    => 'nullable|string|max:191',
            'pilot_id' => 'nullable|max:191',
        ]);

        $login = trim((string) ($data['login'] ?? $data['email'] ?? $data['pilot_id'] ?? ''));

        if ($login === '') {
            return $this->error('401', 'Unauthorized', 'Missing login (email or pilot id)');
        }

        $failKey = 'api_login_fail:'.sha1(strtolower($login));

        if ((int) Cache::get($failKey, 0) >= self::MAX_FAILS) {
            return $this->error('429', 'Too Many Requests', 'Too many failed attempts. Try again later.');
        }

        $user = $this->findUser($login);

        if ($user === null || !Hash::check((string) $data['password'], (string) $user->password)) {
            Cache::put($failKey, ((int) Cache::get($failKey, 0)) + 1, self::FAIL_TTL);

            Log::warning('API login failed', ['login' => $login, 'ip' => $request->ip()]);

            return $this->error('401', 'Unauthorized', 'Invalid credentials');
        }

        if ($user->state !== UserState::ACTIVE && $user->state !== UserState::ON_LEAVE) {
            Log::warning('API login rejected: user not active', ['user_id' => $user->id, 'state' => $user->state]);

            return $this->error('403', 'Forbidden', 'User is not ACTIVE, please contact an administrator');
        }

        Cache::forget($failKey);

        $created = false;

        if (empty($user->api_key)) {
            $user->api_key = Utils::generateApiKey();
            $user->save();
            $created = true;
        }

        Log::info('API login OK', ['user_id' => $user->id, 'api_key_created' => $created]);

        return response()->json([
            'api_key' => $user->api_key,
            'created' => $created,
            'user'    => [
                'id'         => $user->id,
                'pilot_id'   => $user->pilot_id,
                'ident'      => $user->ident,
                'name'       => $user->name,
                'email'      => $user->email,
                'airline_id' => $user->airline_id,
                'rank'       => $user->rank?->name,
                'state'      => $user->state,
            ],
        ]);
    }

    /**
     * Busca por email o pilot_id. Tambien acepta el formato "VHR017" quitando
     * el prefijo de la aerolinea, porque es el ident que ve el piloto.
     */
    private function findUser(string $login): ?User
    {
        $user = User::where('email', $login)->orWhere('pilot_id', $login)->first();

        if ($user !== null) {
            return $user;
        }

        if (preg_match('/^[A-Z]{2,4}(\d+)$/i', $login, $m)) {
            return User::where('pilot_id', $m[1])->first();
        }

        return null;
    }

    private function error(string $code, string $http, string $message): JsonResponse
    {
        return response()->json([
            'error' => [
                'code'      => $code,
                'http_code' => $http,
                'message'   => $message,
            ],
        ], (int) $code);
    }
}
