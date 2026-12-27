<x-admin-layout title="Detail Batch Payroll">
    <div class="space-y-4">
        <div class="flex items-center justify-between gap-3">
            <a href="{{ route('finance.batches.index') }}" class="text-sm text-amber-700 hover:text-amber-800">&larr; Kembali</a>
            <div class="flex items-center gap-2">
                <a href="{{ route('finance.batches.export', $batch) }}" class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700">Download Excel</a>
                @if ($batch->status === 'submitted' && in_array(auth()->user()?->role?->value, ['super_admin','finance'], true))
                    <form method="POST" action="{{ route('finance.batches.mark-paid', $batch) }}" onsubmit="return confirm('Tandai batch ini sebagai PAID? Semua item di batch akan menjadi paid.');">
                        @csrf
                        <button class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">Tandai Paid</button>
                    </form>
                @endif
            </div>
        </div>

        @if ($batch->status === 'submitted' && in_array(auth()->user()?->role?->value, ['super_admin','finance'], true))
            <div class="rounded-xl border border-rose-200 bg-rose-50 p-4">
                <h3 class="text-sm font-semibold text-rose-900">Reject Batch (kembalikan ke HRD)</h3>
                <p class="text-xs text-rose-800 mt-1">Jika data tidak sesuai, Finance dapat reject batch ini. Batch akan dikembalikan ke HRD untuk direview/revisi ulang (data tidak hilang, audit tercatat).</p>
                <form method="POST" action="{{ route('finance.batches.reject', $batch) }}" class="mt-3 flex flex-col sm:flex-row gap-2" onsubmit="return confirm('Reject batch ini dan kembalikan ke HRD?');">
                    @csrf
                    <input type="text" name="reason" required maxlength="1000" placeholder="Alasan reject (wajib)" class="flex-1 rounded-lg border-rose-300 text-sm focus:border-rose-500 focus:ring-rose-500">
                    <button class="rounded-lg bg-rose-600 px-4 py-2 text-sm font-semibold text-white hover:bg-rose-700">Reject & Kembalikan ke HRD</button>
                </form>
            </div>
        @endif

        @if ($batch->status === 'rejected')
            <div class="rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-900">
                <p class="font-semibold">Batch ini sudah direject dan dikembalikan ke HRD.</p>
                <p class="mt-1">Alasan: {{ $batch->rejection_reason ?? '-' }}</p>
                <p class="text-xs mt-1">Oleh: {{ $batch->rejector?->name ?? '-' }} {{ $batch->rejected_at?->format('d M Y H:i') }}</p>
            </div>
        @endif

        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 text-sm">
                <div><p class="text-slate-500">Batch</p><p class="font-semibold text-slate-900">{{ $batch->batch_code }}</p></div>
                <div><p class="text-slate-500">Periode</p><p class="font-semibold text-slate-900">{{ $batch->period_start?->format('d M Y') }} - {{ $batch->period_end?->format('d M Y') }}</p></div>
                <div><p class="text-slate-500">Disubmit HRD</p><p class="font-semibold text-slate-900">{{ $batch->submitter?->name ?? '-' }}</p><p class="text-xs text-slate-500">{{ $batch->submitted_at?->format('d M Y H:i') }}</p></div>
                <div><p class="text-slate-500">Status</p>
                    <span class="inline-flex rounded-full border px-2.5 py-1 text-xs font-medium {{ $batch->status === 'paid' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-amber-50 text-amber-700 border-amber-200' }}">{{ $batch->status === 'paid' ? 'Paid' : 'Submitted (Pending Payment)' }}</span>
                    @if($batch->finance_marked_at)
                        <p class="text-xs text-slate-500 mt-1">Paid oleh {{ $batch->financeMarker?->name ?? '-' }} ({{ $batch->finance_marked_at?->format('d M Y H:i') }})</p>
                    @endif
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-4">
            <div class="rounded-xl border border-slate-200 bg-white p-4"><p class="text-sm text-slate-500">Total Pekerja</p><p class="mt-1 text-2xl font-bold text-slate-900">{{ $payrolls->pluck('employee_id')->unique()->count() }}</p></div>
            <div class="rounded-xl border border-slate-200 bg-white p-4"><p class="text-sm text-slate-500">Total Baris</p><p class="mt-1 text-2xl font-bold text-slate-900">{{ $payrolls->count() }}</p></div>
            <div class="rounded-xl border border-amber-200 bg-amber-50 p-4"><p class="text-sm text-amber-700">Total Tagihan Client</p><p class="mt-1 text-2xl font-bold text-amber-700">Rp {{ number_format($batch->total_amount,0,',','.') }}</p></div>
            <div class="rounded-xl border border-slate-200 bg-white p-4"><p class="text-sm text-slate-500">THP Bruto</p><p class="mt-1 text-2xl font-bold text-slate-900">Rp {{ number_format($payment['gross_total'],0,',','.') }}</p></div>
            <div class="rounded-xl border border-rose-200 bg-rose-50 p-4"><p class="text-sm text-rose-700">Biaya Administrasi Transfer</p><p class="mt-1 text-2xl font-bold text-rose-700">Rp {{ number_format($payment['fee_total'],0,',','.') }}</p></div>
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4"><p class="text-sm text-emerald-700">THP Bersih</p><p class="mt-1 text-2xl font-bold text-emerald-700">Rp {{ number_format($payment['net_total'],0,',','.') }}</p></div>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-4 py-3 text-left font-semibold text-slate-600">Tanggal</th>
                            <th class="px-4 py-3 text-left font-semibold text-slate-600">Pekerja</th>
                            <th class="px-4 py-3 text-left font-semibold text-slate-600">Divisi</th>
                            <th class="px-4 py-3 text-left font-semibold text-slate-600">Masuk</th>
                            <th class="px-4 py-3 text-left font-semibold text-slate-600">Keluar</th>
                            <th class="px-4 py-3 text-left font-semibold text-slate-600">Durasi</th>
                            <th class="px-4 py-3 text-right font-semibold text-slate-600">Base</th>
                            <th class="px-4 py-3 text-right font-semibold text-slate-600">OT</th>
                            <th class="px-4 py-3 text-right font-semibold text-slate-600">Admin</th>
                            <th class="px-4 py-3 text-right font-semibold text-slate-600">Total</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($payrolls as $p)
                            <tr>
                                <td class="px-4 py-3 text-slate-700 whitespace-nowrap">{{ $p->work_date?->format('d M Y') }}</td>
                                <td class="px-4 py-3 text-slate-900 font-medium">{{ $p->employee?->full_name ?? '-' }}<div class="text-[11px] text-slate-400">{{ $p->employee?->employee_code }}</div></td>
                                <td class="px-4 py-3 text-slate-700">{{ $p->division?->name ?? '-' }}</td>
                                <td class="px-4 py-3 text-slate-700">{{ $p->check_in_at?->format('H:i') }}</td>
                                <td class="px-4 py-3 text-slate-700">{{ $p->check_out_at?->format('H:i') }}</td>
                                <td class="px-4 py-3 text-slate-700 whitespace-nowrap">{{ floor($p->actual_work_minutes/60) }}j {{ $p->actual_work_minutes%60 }}m <span class="text-[11px] text-slate-400">{{ $p->is_night_shift ? '(malam)' : '(siang)' }}</span></td>
                                <td class="px-4 py-3 text-right text-slate-700">Rp {{ number_format($p->client_base_amount,0,',','.') }}</td>
                                <td class="px-4 py-3 text-right text-slate-700">Rp {{ number_format($p->client_ot_amount,0,',','.') }}<div class="text-[11px] text-slate-400">{{ $p->client_ot_hours }} jam x {{ number_format($p->client_ot_rate,0,',','.') }}</div></td>
                                <td class="px-4 py-3 text-right text-slate-700">Rp {{ number_format($p->client_admin_fee,0,',','.') }}</td>
                                <td class="px-4 py-3 text-right font-semibold text-slate-900">Rp {{ number_format($p->client_total_amount,0,',','.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-100">
                <h3 class="font-semibold text-slate-900">Laporan Pembayaran Pekerja (THP)</h3>
                <p class="text-xs text-slate-500 mt-0.5">Biaya administrasi transfer (BCA Rp {{ number_format($feeConfig['bca'],0,',','.') }}, non-BCA Rp {{ number_format($feeConfig['non_bca'],0,',','.') }}) dipotong sekali per pekerja untuk transaksi gajian ini.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-4 py-3 text-left font-semibold text-slate-600">Kode</th>
                            <th class="px-4 py-3 text-left font-semibold text-slate-600">Nama Pekerja</th>
                            <th class="px-4 py-3 text-left font-semibold text-slate-600">Bank &amp; Rekening</th>
                            <th class="px-4 py-3 text-right font-semibold text-slate-600">THP Bruto</th>
                            <th class="px-4 py-3 text-right font-semibold text-slate-600">Biaya Administrasi Transfer</th>
                            <th class="px-4 py-3 text-right font-semibold text-slate-600">THP Bersih</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($payment['rows'] as $row)
                            <tr>
                                <td class="px-4 py-3 font-mono text-slate-700">{{ $row['employee_code'] ?? '-' }}</td>
                                <td class="px-4 py-3 font-medium text-slate-900">{{ $row['full_name'] ?? '-' }}</td>
                                <td class="px-4 py-3 text-slate-700">{{ $row['bank_name'] ?? '-' }}<div class="text-[11px] text-slate-400">{{ $row['bank_account_no'] ?? '-' }}</div></td>
                                <td class="px-4 py-3 text-right text-slate-700">Rp {{ number_format($row['gross'],0,',','.') }}</td>
                                <td class="px-4 py-3 text-right text-rose-700">Rp {{ number_format($row['fee'],0,',','.') }}</td>
                                <td class="px-4 py-3 text-right font-semibold text-emerald-700">Rp {{ number_format($row['net'],0,',','.') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-4 py-10 text-center text-slate-500">Belum ada rincian THP.</td></tr>
                        @endforelse
                    </tbody>
                    <tfoot class="bg-slate-50 font-semibold">
                        <tr>
                            <td colspan="3" class="px-4 py-3 text-right text-slate-700">TOTAL</td>
                            <td class="px-4 py-3 text-right text-slate-900">Rp {{ number_format($payment['gross_total'],0,',','.') }}</td>
                            <td class="px-4 py-3 text-right text-rose-700">Rp {{ number_format($payment['fee_total'],0,',','.') }}</td>
                            <td class="px-4 py-3 text-right text-emerald-700">Rp {{ number_format($payment['net_total'],0,',','.') }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <p class="text-xs text-slate-500">Data batch ini bersifat final (snapshot dari submit HRD). Finance tidak dapat mengubah jam/tarif/pekerja.</p>
    </div>
</x-admin-layout>