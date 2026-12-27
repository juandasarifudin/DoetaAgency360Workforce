<x-admin-layout title="Pengaturan Sistem">
    <div class="max-w-4xl space-y-4">
        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <h1 class="text-lg font-semibold text-slate-900">Pengaturan Sistem (Super Admin)</h1>
            <p class="text-sm text-slate-600 mt-1">Parameter jam mulai shift malam, tarif payroll, biaya administrasi transfer, dan izin pengelolaan token registrasi. Perubahan berlaku untuk perhitungan berikutnya; data payroll lama tetap memakai snapshot tarif saat submit.</p>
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

        <div class="rounded-xl border border-slate-200 bg-white p-5 space-y-4">
            <div>
                <h2 class="font-semibold text-slate-900">Jam Shift Malam &amp; Tarif Perhitungan Payroll</h2>
                <p class="text-xs text-slate-600 mt-1">Default sesuai spesifikasi awal: malam mulai check-in pukul 21:00, siang Rp175.000, malam Rp210.000, OT siang Rp19.400/jam, OT malam Rp23.300/jam, admin Rp6.000, pekerja base Rp150.000 &amp; OT Rp15.000/jam. Nilai dibekukan (snapshot) di setiap payroll saat di-submit HRD.</p>
            </div>
            <form method="POST" action="{{ route('settings.payroll-rules.update') }}" class="space-y-4">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Jam Mulai Shift Malam (WIB)</label>
                        <select name="night_start_hour" required class="w-full rounded-lg border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500">
                            @for ($h = 0; $h <= 23; $h++)
                                <option value="{{ $h }}" @selected((int) old('night_start_hour', $payrollRules['night_start_hour']) === $h)>{{ sprintf('%02d:00', $h) }}</option>
                            @endfor
                        </select>
                        <p class="mt-1 text-[11px] text-slate-500">Check-in pada atau setelah jam ini dihitung malam.</p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Prorata Jika Durasi &lt; (jam)</label>
                        <input type="number" name="prorated_under_hours" min="1" max="12" required value="{{ old('prorated_under_hours', $payrollRules['prorated_under_hours']) }}" class="w-full rounded-lg border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">OT Client Setelah (jam)</label>
                        <input type="number" name="overtime_after_hours" min="1" max="16" required value="{{ old('overtime_after_hours', $payrollRules['overtime_after_hours']) }}" class="w-full rounded-lg border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500">
                    </div>
                </div>

                <div class="border-t border-slate-100 pt-4">
                    <p class="text-xs font-semibold text-slate-700 mb-3">Tarif Client (tagihan ke Borobudur)</p>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
                        <div>
                            <label class="block text-xs font-medium text-slate-600 mb-1">Base Siang (Rp)</label>
                            <input type="number" name="client_day_base" min="0" max="10000000" required value="{{ old('client_day_base', $payrollRules['client_day_base']) }}" class="w-full rounded-lg border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-600 mb-1">Base Malam (Rp)</label>
                            <input type="number" name="client_night_base" min="0" max="10000000" required value="{{ old('client_night_base', $payrollRules['client_night_base']) }}" class="w-full rounded-lg border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-600 mb-1">OT Siang / jam (Rp)</label>
                            <input type="number" name="client_day_ot" min="0" max="1000000" required value="{{ old('client_day_ot', $payrollRules['client_day_ot']) }}" class="w-full rounded-lg border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-600 mb-1">OT Malam / jam (Rp)</label>
                            <input type="number" name="client_night_ot" min="0" max="1000000" required value="{{ old('client_night_ot', $payrollRules['client_night_ot']) }}" class="w-full rounded-lg border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-600 mb-1">Admin Fee / hadir (Rp)</label>
                            <input type="number" name="client_admin_fee" min="0" max="1000000" required value="{{ old('client_admin_fee', $payrollRules['client_admin_fee']) }}" class="w-full rounded-lg border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500">
                        </div>
                    </div>
                </div>

                <div class="border-t border-slate-100 pt-4">
                    <p class="text-xs font-semibold text-slate-700 mb-3">Tarif Pekerja (THP internal)</p>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label class="block text-xs font-medium text-slate-600 mb-1">Base Pekerja (Rp)</label>
                            <input type="number" name="worker_base" min="0" max="10000000" required value="{{ old('worker_base', $payrollRules['worker_base']) }}" class="w-full rounded-lg border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-600 mb-1">OT Pekerja / jam (Rp)</label>
                            <input type="number" name="worker_ot" min="0" max="1000000" required value="{{ old('worker_ot', $payrollRules['worker_ot']) }}" class="w-full rounded-lg border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500">
                        </div>
                        <div>
                            <label class="block text-xs font-medium text-slate-600 mb-1">OT Pekerja Mulai Jam Ke-</label>
                            <input type="number" name="worker_ot_from_hour" min="2" max="24" required value="{{ old('worker_ot_from_hour', $payrollRules['worker_ot_from_hour']) }}" class="w-full rounded-lg border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500">
                            <p class="mt-1 text-[11px] text-slate-500">Default 11 (jam ke-10 unpaid loyalty).</p>
                        </div>
                    </div>
                </div>

                <div class="flex justify-end">
                    <button type="submit" class="rounded-lg bg-amber-600 px-4 py-2 text-sm font-semibold text-white hover:bg-amber-700">Simpan Aturan Shift &amp; Tarif</button>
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
