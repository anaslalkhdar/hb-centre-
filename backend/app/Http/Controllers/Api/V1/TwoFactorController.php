<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PragmaRX\Google2FA\Google2FA;

class TwoFactorController extends Controller
{
    public function setup(Request $request, Google2FA $google2fa): JsonResponse
    {
        $this->authorize('two_factor.manage');

        $secret = $google2fa->generateSecretKey();
        $request->user()->forceFill([
            'two_factor_secret' => $secret,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();

        return response()->json([
            'data' => [
                'secret' => $secret,
                'otpauth_url' => $google2fa->getQRCodeUrl(
                    (string) config('hb.center.name'),
                    $request->user()->email,
                    $secret,
                ),
            ],
        ]);
    }

    public function confirm(Request $request, Google2FA $google2fa): JsonResponse
    {
        $this->authorize('two_factor.manage');
        $data = $request->validate([
            'code' => ['required', 'string'],
        ]);

        $user = $request->user();
        if ($user->two_factor_secret === null || ! $google2fa->verifyKey($user->two_factor_secret, $data['code'])) {
            throw ValidationException::withMessages([
                'code' => 'Code d’authentification invalide.',
            ]);
        }

        $codes = collect(range(1, 8))->map(fn () => Str::upper(Str::random(10)))->all();
        $user->forceFill([
            'two_factor_recovery_codes' => $codes,
            'two_factor_confirmed_at' => now(),
        ])->save();

        return response()->json([
            'data' => [
                'recovery_codes' => $codes,
            ],
        ]);
    }

    public function destroy(Request $request): JsonResponse
    {
        $this->authorize('two_factor.manage');
        $request->user()->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();

        return response()->json(['message' => 'Authentification à deux facteurs désactivée.']);
    }
}
