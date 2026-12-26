<x-admin-layout title="Detail Rekap Tagihan">
    <div class="space-y-4">
        <div class="flex items-center justify-between gap-3">
            <a href="{{ route('payrolls.index', request()->only('date_from','date_to','status')) }}" class="text-sm text-amber-700 hover:text-amber-800">&larr; Kembali</a>
            <div class="flex items-center gap-2">
                @if ($payroll->status !== 'paid')
                    <form method="POST" action="{{ route('payrolls.finalize', $payroll) }}">@csrf<button class="rounded-lg border border-slate-300 px-3 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Finalize</button></form>
                @endif
                @if ($payroll->status !== 'paid')
                    <form method="POST" action="{{ route('payrolls.mark-paid', $payroll) }}" onsubmit="return confirm('Tandai payroll ini sebagai paid?');">@csrf<button class="rounded-lg bg-emerald-600 px-3 py-2 text-sm font-semibold text-white hover:bg-emerald-700">Mark Paid</button></form>
                @endif
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
            <div class="rounded-xl border border-slate-200 bg-white p-5 lg:col-span-1">
                <h2 class="font-semibold text-slate-900 mb-3">Info Shift</h2>
                <dl class="space-y-2 text-sm">
                    <div><dt class="text-slate-500">Pekerja</dt><dd class="font-medium text-slate-900">{{ $payroll->employee?->full_name }} ({{ $payroll->employee?->employee_code }})</dd></div>
                    <div><dt class="text-slate-500">Tanggal Kerja</dt><dd class="font-medium text-slate-900">{{ $payroll->work_date?->format('d M Y') }}</dd></div>
                    <div><dt class="text-slate-500">Lokasi / Divisi</dt><dd class="font-medium text-slate-900">{{ $payroll->location?->name ?? '-' }} / {{ $payroll->division?->name ?? '-' }}</dd></div>
                    <div><dt class="text-slate-500">Check-in Aktual</dt><dd class="font-medium text-slate-900">{{ $payroll->check_in_at?->format('d M Y H:i') }}</dd></div>
                    <div><dt class="text-slate-500">Check-out Aktual</dt><dd class="font-medium text-slate-900">{{ $payroll->check_out_at?->format('d M Y H:i') }}</dd></div>
                    <div><dt class="text-slate-500">Durasi Aktual</dt><dd class="font-medium text-slate-900">{{ floor($payroll->actual_work_minutes/60) }} jam {{ $payroll->actual_work_minutes%60 }} menit ({{ $payroll->actual_work_minutes }} menit)</dd></div>
                    <div><dt class="text-slate-500">Tipe Shift</dt><dd class="font-medium text-slate-900">{{ $payroll->is_night_shift ? 'Malam (check-in >= 21:00)' : 'Siang (check-in < 21:00)' }}</dd></div>
                    <div><dt class="text-slate-500">Status</dt><dd class="font-medium text-slate-900">{{ ucfirst($payroll->status) }}</dd></div>
                </dl>
            </div>

            <div class="rounded-xl border border-slate-200 bg-white p-5 lg:col-span-2">
                <h2 class="font-semibold text-slate-900 mb-3">Rincian Tagihan Client (Borobudur)</h2>
                <div class="rounded-lg border border-slate-200 p-4 max-w-xl">
                    <div class="space-y-1 text-sm">
                        <div class="flex justify-between"><span class="text-slate-600">Base 9 jam ({{ $payroll->is_night_shift ? 'malam' : 'siang' }})</span><span>Rp {{ number_format($payroll->client_base_amount,0,',','.') }}</span></div>
                        <div class="flex justify-between"><span class="text-slate-600">OT ({{ $payroll->client_ot_hours }} jam x Rp {{ number_format($payroll->client_ot_rate,0,',','.') }})</span><span>Rp {{ number_format($payroll->client_ot_amount,0,',','.') }}</span></div>
                        <div class="flex justify-between"><span class="text-slate-600">Biaya Admin</span><span>Rp {{ number_format($payroll->client_admin_fee,0,',','.') }}</span></div>
                        <div class="border-t pt-2 mt-2 flex justify-between font-semibold text-base"><span>Total Tagihan ke Agency</span><span>Rp {{ number_format($payroll->client_total_amount,0,',','.') }}</span></div>
                    </div>
                    <p class="text-[11px] text-slate-500 mt-3">Catatan: 9 jam termasuk 1 jam istirahat. OT dihitung dari jam ke-10 (jam penuh). Malam berlaku jika check-in >= 21:00.</p>
                </div>

                <div class="mt-4">
                    <p class="text-xs font-medium text-slate-500 mb-1">Snapshot Aturan (audit)</p>
                    <pre class="text-[11px] bg-slate-50 border border-slate-200 rounded-lg p-3 overflow-auto">{{ json_encode(json_decode($payroll->rate_snapshot ?? '{}', true), JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE) }}</pre>
                </div>
            </div>
        </div>
    </div>
</x-admin-layout>