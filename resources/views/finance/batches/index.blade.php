<x-admin-layout title="Batch Payroll (Finance)">
    <div class="space-y-4">
        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <h2 class="font-semibold text-slate-900">Batch Payroll dari HRD (Finance Borobudur)</h2>
            <p class="text-sm text-slate-600 mt-1">Finance hanya melihat data yang <span class="font-medium">sudah disubmit HRD</span>. Finance tidak dapat mengubah attendance/jam/tarif. Gunakan halaman ini untuk cek total tagihan dan download Excel rekap.</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
            <div class="rounded-xl border border-slate-200 bg-white p-4"><p class="text-sm text-slate-500">Jumlah Batch</p><p class="mt-1 text-2xl font-bold text-slate-900">{{ $summary['count'] }}</p></div>
            <div class="rounded-xl border border-slate-200 bg-white p-4"><p class="text-sm text-slate-500">Total Tagihan (filter)</p><p class="mt-1 text-2xl font-bold text-slate-900">Rp {{ number_format($summary['total_amount'],0,',','.') }}</p></div>
            <div class="rounded-xl border border-amber-200 bg-amber-50 p-4"><p class="text-sm text-amber-700">Pending Payment</p><p class="mt-1 text-2xl font-bold text-amber-700">Rp {{ number_format($summary['pending_amount'],0,',','.') }}</p></div>
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4"><p class="text-sm text-emerald-700">Paid</p><p class="mt-1 text-2xl font-bold text-emerald-700">Rp {{ number_format($summary['paid_amount'],0,',','.') }}</p></div>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-4">
            <form method="GET" class="grid grid-cols-1 sm:grid-cols-4 gap-3">
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Dari Tanggal (periode)</label>
                    <input type="date" name="date_from" value="{{ $dateFrom }}" class="w-full rounded-lg border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Sampai Tanggal (periode)</label>
                    <input type="date" name="date_to" value="{{ $dateTo }}" class="w-full rounded-lg border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Status</label>
                    <select name="status" class="w-full rounded-lg border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500">
                        <option value="">Semua</option>
                        <option value="submitted" @selected($status==='submitted')>Submitted (Pending Payment)</option>
                        <option value="paid" @selected($status==='paid')>Paid</option>
                        <option value="rejected" @selected($status==='rejected')>Rejected (Dikembalikan ke HRD)</option>
                    </select>
                </div>
                <div class="flex items-end gap-2">
                    <button class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white">Filter</button>
                    <a href="{{ route('finance.batches.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700">Reset</a>
                </div>
            </form>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-4 py-3 text-left font-semibold text-slate-600">Batch</th>
                            <th class="px-4 py-3 text-left font-semibold text-slate-600">Periode</th>
                            <th class="px-4 py-3 text-left font-semibold text-slate-600">Disubmit HRD</th>
                            <th class="px-4 py-3 text-right font-semibold text-slate-600">Pekerja</th>
                            <th class="px-4 py-3 text-right font-semibold text-slate-600">Total Tagihan</th>
                            <th class="px-4 py-3 text-left font-semibold text-slate-600">Status</th>
                            <th class="px-4 py-3 text-right font-semibold text-slate-600">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($batches as $b)
                            <tr>
                                <td class="px-4 py-3 font-medium text-slate-900">{{ $b->batch_code }}<div class="text-[11px] text-slate-400">#{{ $b->id }}</div></td>
                                <td class="px-4 py-3 text-slate-700 whitespace-nowrap">{{ $b->period_start?->format('d M Y') }} - {{ $b->period_end?->format('d M Y') }}</td>
                                <td class="px-4 py-3 text-slate-700">{{ $b->submitter?->name ?? '-' }}<div class="text-[11px] text-slate-400">{{ $b->submitted_at?->format('d M Y H:i') }}</div></td>
                                <td class="px-4 py-3 text-right text-slate-700">{{ $b->total_workers }}</td>
                                <td class="px-4 py-3 text-right font-semibold text-slate-900">Rp {{ number_format($b->total_amount,0,',','.') }}</td>
                                <td class="px-4 py-3">
                                    @php
                                        $badge = match($b->status) {
                                            'paid' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                            'rejected' => 'bg-rose-50 text-rose-700 border-rose-200',
                                            default => 'bg-amber-50 text-amber-700 border-amber-200',
                                        };
                                        $label = match($b->status) {
                                            'paid' => 'Paid',
                                            'rejected' => 'Rejected (Returned to HRD)',
                                            default => 'Submitted (Pending Payment)',
                                        };
                                    @endphp
                                    <span class="inline-flex rounded-full border px-2.5 py-1 text-xs font-medium {{ $badge }}">{{ $label }}</span>
                                    @if($b->status === 'rejected' && $b->rejection_reason)
                                        <div class="text-[10px] text-rose-600 mt-1 line-clamp-2">{{ $b->rejection_reason }}</div>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    <a href="{{ route('finance.batches.show', $b) }}" class="text-amber-700 hover:text-amber-800 font-medium mr-3">Detail</a>
                                    <a href="{{ route('finance.batches.export', $b) }}" class="text-emerald-700 hover:text-emerald-800 font-medium">Download Excel</a>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-4 py-10 text-center text-slate-500">Belum ada batch yang disubmit HRD.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($batches->hasPages())
                <div class="px-4 py-3 border-t border-slate-200">{{ $batches->links() }}</div>
            @endif
        </div>
    </div>
</x-admin-layout>