<x-app-layout title="Ganti Password">
    <div class="min-h-screen bg-slate-100 px-4 py-10 flex items-center justify-center">
        <div class="w-full max-w-md space-y-4">
            <div class="rounded-xl border border-slate-200 bg-white p-6 space-y-1">
                <p class="text-xs font-semibold text-amber-600">JUANDA DOETA AGENCY</p>
                <h1 class="text-xl font-bold text-slate-900">Ganti Password</h1>
                @if ($forced)
                    <p class="text-sm text-amber-800 mt-2 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2">Anda sedang menggunakan password sementara. Silakan buat password baru (minimal 8 karakter) untuk melanjutkan.</p>
                @else
                    <p class="text-sm text-slate-600 mt-1">Perbarui password akun Anda.</p>
                @endif
            </div>

            <form method="POST" action="{{ route('password.change.update') }}" class="rounded-xl border border-slate-200 bg-white p-6 space-y-4">
                @csrf
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Password Saat Ini <span class="text-red-500">*</span></label>
                    <input type="password" name="current_password" required autocomplete="current-password"
                        class="w-full rounded-lg border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Password Baru <span class="text-red-500">*</span></label>
                    <input type="password" name="password" required minlength="8" autocomplete="new-password"
                        class="w-full rounded-lg border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Konfirmasi Password Baru <span class="text-red-500">*</span></label>
                    <input type="password" name="password_confirmation" required minlength="8" autocomplete="new-password"
                        class="w-full rounded-lg border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500">
                </div>
                <button type="submit" class="w-full rounded-lg bg-amber-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-amber-700">Simpan Password Baru</button>
            </form>

            <form method="POST" action="{{ route('logout') }}" class="text-center">
                @csrf
                <button type="submit" class="text-sm text-slate-600 hover:text-slate-900 underline">Keluar</button>
            </form>
        </div>
    </div>
</x-app-layout>
