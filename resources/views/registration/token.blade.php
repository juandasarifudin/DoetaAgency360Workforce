<x-app-layout title="Registrasi Pekerja">
    <div class="min-h-screen flex items-center justify-center bg-slate-100 px-4">
        <div class="w-full max-w-md">
            <div class="bg-white shadow-sm border border-slate-200 rounded-2xl p-6 sm:p-8">
                <p class="text-sm font-semibold text-amber-600">Juanda Doeta Agency</p>
                <h1 class="text-2xl font-bold text-slate-900 mt-1">Registrasi Pekerja</h1>
                <p class="text-sm text-slate-500 mt-2">Masukkan token akses registrasi 6 digit yang berlaku hari ini (berubah setiap pukul 00:00 WIB) untuk melanjutkan.</p>

                @if ($errors->any())
                    <div class="mt-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                        <ul class="list-disc pl-5 space-y-1">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('register.verify-token') }}" class="mt-6 space-y-4">
                    @csrf
                    <div>
                        <label for="access_token" class="block text-sm font-medium text-slate-700 mb-1">Token Akses Registrasi (6 digit)</label>
                        <input id="access_token" name="access_token" type="text" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" minlength="6" required autofocus autocomplete="one-time-code"
                            value="{{ old('access_token') }}" placeholder="000000"
                            class="w-full rounded-lg border-slate-300 text-center text-2xl tracking-[0.4em] font-semibold focus:border-amber-500 focus:ring-amber-500">
                    </div>
                    <button type="submit"
                        class="w-full rounded-lg bg-amber-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-amber-700 focus:outline-none focus:ring-2 focus:ring-amber-500 focus:ring-offset-2">
                        Lanjutkan Registrasi
                    </button>
                </form>

                <p class="mt-5 text-center text-xs text-slate-500">Token hanya diberikan oleh Admin yang berwenang. <a href="{{ route('login') }}" class="text-amber-700 hover:underline">Sudah punya akun? Masuk</a></p>
            </div>
        </div>
    </div>
</x-app-layout>
