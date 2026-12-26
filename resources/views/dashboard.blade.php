<x-admin-layout title="Dashboard">
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-6">
        <div class="rounded-xl border border-slate-200 bg-white p-4">
            <p class="text-sm text-slate-500">Peran Anda</p>
            <p class="mt-2 text-xl font-semibold text-slate-900 capitalize">{{ str_replace('_',' ', $user->role?->value ?? $user->role) }}</p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4">
            <p class="text-sm text-slate-500">Total User</p>
            <p class="mt-2 text-2xl font-bold text-slate-900">{{ $stats['users'] }}</p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4">
            <p class="text-sm text-slate-500">Pekerja Aktif</p>
            <p class="mt-2 text-2xl font-bold text-emerald-600">{{ $stats['active_workers'] }}</p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4">
            <p class="text-sm text-slate-500">Pekerja Nonaktif/Blacklist</p>
            <p class="mt-2 text-2xl font-bold text-amber-600">{{ $stats['inactive_workers'] }}</p>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <h2 class="font-semibold text-slate-900">Tahap 1 (MVP)</h2>
            <p class="text-sm text-slate-600 mt-2">Fondasi yang sudah aktif: login, role user, proteksi akses, dan master pekerja.</p>
            <ul class="mt-3 text-sm text-slate-700 space-y-1 list-disc pl-5">
                <li>Login/logout sesi aman (CSRF, session regenerate).</li>
                <li>Role: Super Admin, Admin, Recruitment, PIC, Finance, Worker.</li>
                <li>Master pekerja: tambah, edit, hapus (soft delete), cari/filter.</li>
            </ul>
            @if (in_array($user->role?->value ?? $user->role, ['super_admin','admin','recruitment'], true))
                <a href="{{ route('employees.index') }}" class="inline-flex mt-4 rounded-lg bg-amber-600 px-4 py-2 text-sm font-semibold text-white hover:bg-amber-700">Kelola Pekerja</a>
            @endif
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <h2 class="font-semibold text-slate-900">Tahap Berikutnya</h2>
            <ul class="mt-3 text-sm text-slate-700 space-y-1 list-disc pl-5">
                <li>Input manpower request & generate slot (anti double booking).</li>
                <li>Worker booking slot (lock transaksi, cegah bentrok).</li>
                <li>Roster admin & penggantian pekerja.</li>
                <li>PIC dynamic QR + check-in/out GPS.</li>
                <li>Payroll, invoice, margin (snapshot tarif).</li>
            </ul>
            <p class="mt-3 text-xs text-slate-500">Foto selfie sementara dinonaktifkan untuk hemat storage.</p>
        </div>
    </div>
</x-admin-layout>
