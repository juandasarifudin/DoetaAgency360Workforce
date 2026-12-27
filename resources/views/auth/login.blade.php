<x-app-layout title="Login">
    <div class="min-h-screen flex items-center justify-center bg-slate-100 px-4">
        <div class="w-full max-w-md">
            <div class="bg-white shadow-sm border border-slate-200 rounded-2xl p-6 sm:p-8">
                <div class="mb-6">
                    <p class="text-sm font-semibold text-amber-600">Juanda Doeta Agency</p>
                    <h1 class="text-2xl font-bold text-slate-900 mt-1">Doeta 360 Workforce</h1>
                    <p class="text-sm text-slate-500 mt-2">Masuk untuk mengelola operasional pekerja part-time.</p>
                </div>

                @if (session('success'))
                    <div class="mb-4 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">{{ session('success') }}</div>
                @endif

                @if ($errors->any())
                    <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                        {{ $errors->first() }}
                    </div>
                @endif

                <form method="POST" action="{{ route('login.attempt') }}" class="space-y-4">
                    @csrf
                    <div>
                        <label for="login_id" class="block text-sm font-medium text-slate-700 mb-1">ID Login</label>
                        <input id="login_id" name="login_id" type="text" value="{{ old('login_id') }}" required autofocus autocomplete="username"
                            class="w-full rounded-lg border-slate-300 shadow-sm focus:border-amber-500 focus:ring-amber-500 uppercase"
                            placeholder="Contoh: SA-0001 / ADM-0001 / JDA-0001">
                        <p class="mt-1 text-[11px] text-slate-500">Gunakan ID Login yang dikirim ke email Anda (bukan email).</p>
                    </div>
                    <div>
                        <label for="password" class="block text-sm font-medium text-slate-700 mb-1">Password</label>
                        <input id="password" name="password" type="password" required
                            class="w-full rounded-lg border-slate-300 shadow-sm focus:border-amber-500 focus:ring-amber-500"
                            placeholder="Masukkan password">
                    </div>
                    <label class="flex items-center gap-2 text-sm text-slate-600">
                        <input type="checkbox" name="remember" class="rounded border-slate-300 text-amber-600 focus:ring-amber-500">
                        Ingat saya
                    </label>
                    <button type="submit"
                        class="w-full rounded-lg bg-amber-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-amber-700 focus:outline-none focus:ring-2 focus:ring-amber-500 focus:ring-offset-2">
                        Masuk
                    </button>
                </form>
            </div>
            <p class="mt-4 text-center text-xs text-slate-500">Aplikasi internal Juanda Doeta Agency.<br><a href="{{ route('register.token') }}" class="text-amber-700 hover:underline">Daftar sebagai Pekerja Baru</a></p>
        </div>
    </div>
</x-app-layout>
