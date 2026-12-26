<?php

namespace App\Http\Middleware;

use App\Services\RegistrationTokenService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureRegistrationToken
{
    public function handle(Request $request, Closure $next): Response
    {
        $tokens = app(RegistrationTokenService::class);
        $verifiedAt = $request->session()->get('registration_token_verified_at');
        $token = $tokens->active();

        if (
            ! $verifiedAt ||
            ! $token->rotated_at ||
            $verifiedAt < $token->rotated_at->timestamp ||
            $verifiedAt >= $token->expires_at->timestamp
        ) {
            $request->session()->forget('registration_token_verified_at');

            return redirect()->route('register.token')
                ->withErrors(['access_token' => 'Token akses registrasi berlaku 1 hari (hingga 00:00 WIB). Silakan masukkan token aktif terlebih dahulu.']);
        }

        return $next($request);
    }
}
