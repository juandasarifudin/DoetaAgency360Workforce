<x-admin-layout title="Pengaturan Sistem">
    <div class="max-w-4xl space-y-4">
        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <h1 class="text-lg font-semibold text-slate-900">Pengaturan Sistem (Super Admin)</h1>
            <p class="text-sm text-slate-600 mt-1">Parameter biaya administrasi transfer dan izin pengelolaan token registrasi. Perubahan berlaku untuk transaksi gajian berikutnya.</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 space-y-4">
            <h2 class="font-semibold text-slate-900">Biaya Administrasi Transfer</h2>
            <p class="text-xs text-slate-600">Dipotong sekali per transaksi gajian dari THP pekerja (bukan per hari kerja). Nilai bawaan: BCA Rp0, non-BCA Rp2.500.</p>
            <form method="POST" action="{{ route('settings.transfer-fee.update') }}" class="grid grid-cols-1 sm:grid-cols-2 gap-4 items-end">
                @csrf
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Biaya Transfer BCA (Rp)</label>
                    <input type="number" name="bca_fee" min="0" max="100000" required value="{{ old('bca_fee', $feeConfig['bca']) }}"
                        class="w-full rounded-lg border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Biaya Transfer Non-BCA (Rp)</label>
                    <input type="number" name="non_bca_fee" min="0" max="100000" required value="{{ old('non_bca_fee', $feeConfig['non_bca']) }}"
                        class="w-full rounded-lg border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500">
                </div>
                <div class="sm:col-span-2">
                    <button type="submit" class="rounded-lg bg-amber-600 px-4 py-2 text-sm font-semibold text-white hover:bg-amber-700">Simpan Parameter Biaya</button>
                </div>
            </form>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 space-y-3">
            <h2 class="font-semibold text-slate-900">Izin Token Registrasi untuk Admin</h2>
            <p class="text-xs text-slate-600">Super Admin selalu memiliki akses. Admin hanya dapat melihat/mengelola token registrasi jika izin ini aktif.</p>
            <div class="divide-y divide-slate-100">
                @forelse ($admins as $admin)
                    <form method="POST" action="{{ route('settings.token-permission.update', $admin) }}" class="py-3 flex flex-wrap items-center justify-between gap-3">
                        @csrf
                        <div>
                            <p class="text-sm font-medium text-slate-900">{{ $admin->name }}</p>
                            <p class="text-xs text-slate-500">{{ $admin->email }}</p>
                        </div>
                        <label class="flex items-center gap-2 text-sm text-slate-700">
                            <input type="hidden" name="can_manage_registration_token" value="0">
                            <input type="checkbox" name="can_manage_registration_token" value="1" @checked($admin->can_manage_registration_token)
                                onchange="this.form.submit()" class="rounded border-slate-300 text-amber-600 focus:ring-amber-500">
                            Izin kelola token
                        </label>
                    </form>
                @empty
                    <p class="py-3 text-sm text-slate-500">Belum ada user dengan role Admin.</p>
                @endforelse
            </div>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5 space-y-3">
            <h2 class="font-semibold text-slate-900">Log Audit Terbaru</h2>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-xs">
                    <thead class="bg-slate-50"><tr>
                        <th class="px-3 py-2 text-left font-semibold text-slate-600">Waktu</th>
                        <th class="px-3 py-2 text-left font-semibold text-slate-600">Aktor</th>
                        <th class="px-3 py-2 text-left font-semibold text-slate-600">Aksi</th>
                        <th class="px-3 py-2 text-left font-semibold text-slate-600">Detail</th>
                    </tr></thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($auditLogs as $log)
                            <tr>
                                <td class="px-3 py-2 whitespace-nowrap text-slate-600">{{ $log->created_at?->format('d M Y H:i') }}</td>
                                <td class="px-3 py-2 text-slate-800">{{ $log->actor?->name ?? 'Sistem' }}</td>
                                <td class="px-3 py-2 font-mono text-slate-700">{{ $log->action }}</td>
                                <td class="px-3 py-2 text-slate-600 max-w-md break-all">{{ $log->details }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-3 py-6 text-center text-slate-500">Belum ada log audit.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-admin-layout>
