<x-admin-layout title="Token Registrasi Harian">
    <div class="max-w-2xl space-y-4">
        <div class="rounded-xl border border-amber-200 bg-amber-50 p-5">
            <h1 class="text-lg font-semibold text-amber-900">Token Akses Registrasi Harian</h1>
            <p class="text-sm text-amber-800 mt-1">Halaman ini hanya dapat diakses oleh Super Admin dan Admin yang memiliki izin. Jangan bagikan token ke selain calon pekerja yang akan mendaftar. Token berganti otomatis setiap pukul 00:00 WIB.</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-6 space-y-4">
            <div>
                <p class="text-xs uppercase tracking-wide text-slate-500">Token Aktif (6 Digit)</p>
                <p class="mt-2 font-mono text-4xl font-bold tracking-[0.35em] text-slate-900 select-all">{{ $plain }}</p>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 border-t border-slate-100 pt-4 text-sm">
                <div>
                    <p class="text-slate-500">Berlaku Hingga</p>
                    <p class="font-semibold text-slate-900">{{ $expiresAtWib->format('d M Y, H:i') }} WIB</p>
                </div>
                <div>
                    <p class="text-slate-500">Terakhir Drotasi</p>
                    <p class="font-semibold text-slate-900">{{ $token->rotated_at?->timezone(\App\Services\RegistrationTokenService::TIMEZONE)->format('d M Y, H:i') }} WIB</p>
                    <p class="text-xs text-slate-500">{{ $token->rotator?->name ?? 'Sistem (otomatis 00:00 WIB)' }}</p>
                </div>
            </div>
            @if ($canRotate)
                <form method="POST" action="{{ route('registration.token.rotate') }}" class="border-t border-slate-100 pt-4" onsubmit="return confirm('Rotasi token sekarang? Token lama langsung tidak berlaku.');">
                    @csrf
                    <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">Rotasi Token Sekarang</button>
                </form>
            @endif
        </div>
    </div>
</x-admin-layout>
