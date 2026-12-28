<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use PragmaRX\Google2FA\Google2FA;

class AuthController extends Controller
{
    public function login(LoginRequest $request, Google2FA $google2fa, AuditLogger $audit): JsonResponse
    {
        $user = User::query()->where('email', $request->string('email'))->first();

        if ($user === null || ! Hash::check($request->string('password'), $user->password)) {
            throw ValidationException::withMessages([
                'email' => 'Identifiants incorrects.',
            ]);
        }

        if (! $user->is_active) {
            throw ValidationException::withMessages([
                'email' => 'Ce compte est désactivé.',
            ]);
        }

        if ($user->two_factor_confirmed_at !== null) {
            $code = (string) $request->input('one_time_password', '');
            if ($code === '') {
                return response()->json([
                    'message' => 'Code d’authentification requis.',
                    'code' => 'two_factor_required',
                ], 422);
            }

            $totp = $google2fa->verifyKey((string) $user->two_factor_secret, $code);
            if (! $totp && ! $this->consumeRecoveryCode($user, $code)) {
                throw ValidationException::withMessages([
                    'one_time_password' => 'Code d’authentification invalide.',
                ]);
            }
        }

        Auth::login($user);
        $request->session()->regenerate();
        $user->forceFill(['last_login_at' => now()])->save();
        $audit->log('auth.login', $user);

        return response()->json([
            'data' => new UserResource($user->load('practitionerProfile')),
        ]);
    }

    public function logout(Request $request, AuditLogger $audit): JsonResponse
    {
        $audit->log('auth.logout', $request->user());
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json(['message' => 'Déconnecté.']);
    }

    public function me(Request $request): UserResource
    {
        return new UserResource($request->user()->load('practitionerProfile'));
    }

    private function consumeRecoveryCode(User $user, string $code): bool
    {
        $codes = $user->two_factor_recovery_codes ?? [];
        $remaining = [];
        $used = false;

        foreach ($codes as $stored) {
            if (! $used && strlen($stored) === strlen($code) && hash_equals($stored, $code)) {
                $used = true;

                continue;
            }
            $remaining[] = $stored;
        }

        if (! $used) {
            return false;
        }

        $user->two_factor_recovery_codes = $remaining;
        $user->save();

        return true;
    }
}
