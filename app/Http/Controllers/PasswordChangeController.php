<?php

namespace App\Http\Controllers;

use App\Services\TemporaryPasswordService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class PasswordChangeController extends Controller
{
    public function edit(): View
    {
        return view('auth.password-change', [
            'forced' => (bool) auth()->user()?->must_change_password,
        ]);
    }

    public function update(Request $request, TemporaryPasswordService $passwords): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'current_password' => ['required', 'string', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'current_password.current_password' => 'Password saat ini tidak sesuai.',
            'password.confirmed' => 'Konfirmasi password baru tidak cocok.',
        ]);

        if (Hash::check($data['password'], $user->password)) {
            return back()->withErrors(['password' => 'Password baru harus berbeda dari password saat ini.']);
        }

        $user->update(['password' => $data['password']]); // hashed by User cast
        $passwords->markChanged($user, $user->id);

        $request->session()->regenerate();

        return redirect()->route('dashboard')
            ->with('success', 'Password berhasil diganti. Silakan gunakan password baru untuk login berikutnya.');
    }
}
