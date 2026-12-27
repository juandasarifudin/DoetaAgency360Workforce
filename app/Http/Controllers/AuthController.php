<?php

namespace App\Http\Controllers;

use App\Services\LoginIdService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showLogin(): View|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'login_id' => ['required', 'string', 'max:30'],
            'password' => ['required', 'string'],
        ], [
            'login_id.required' => 'ID Login wajib diisi.',
        ]);

        $loginId = LoginIdService::normalize($data['login_id']);

        if (! Auth::attempt(['login_id' => $loginId, 'password' => $data['password']], $request->boolean('remember'))) {
            return back()->withErrors([
                'login_id' => 'ID Login atau password tidak sesuai.',
            ])->onlyInput('login_id');
        }

        $request->session()->regenerate();

        $user = $request->user();
        if ($user && ! $user->is_active) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return back()->withErrors(['login_id' => 'Akun Anda nonaktif. Hubungi Admin.'])->onlyInput('login_id');
        }

        if ($user && $user->must_change_password) {
            return redirect()->route('password.change');
        }

        $user?->forceFill(['last_login_at' => now()])->save();

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
