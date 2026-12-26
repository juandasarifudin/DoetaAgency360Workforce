<x-admin-layout title="Rekap Tagihan (Payroll)">
    <div class="space-y-4">
        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <div class="flex flex-col lg:flex-row lg:items-start lg:justify-between gap-4">
                <div>
                    <h2 class="font-semibold text-slate-900">Rekap Tagihan ke Borobudur (Payroll)</h2>
                    <p class="text-sm text-slate-600 mt-1">Dihitung dari attendance yang sudah <span class="font-medium">check-out aktual</span>. Snapshot tarif disimpan saat generate. Gunakan rentang tanggal untuk rekap periode.</p>
                    <p class="text-xs text-slate-500 mt-1">Aturan: siang (&lt; 21:00) 9 jam = Rp 175.000 + admin Rp 6.000 = Rp 181.000. OT siang Rp 19.400/jam. Malam (&gt;= 21:00) 9 jam = Rp 210.000 + admin Rp 6.000 = Rp 216.000. OT malam Rp 23.300/jam.</p>
                </div>
                <form method="POST" action="{{ route('payrolls.generate') }}" class="flex flex-col sm:flex-row gap-2 items-start sm:items-end">
                    @csrf
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Dari Tanggal</label>
                        <input type="date" name="date_from" value="{{ $dateFrom }}" class="rounded-lg border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500">
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Sampai Tanggal</label>
                        <input type="date" name="date_to" value="{{ $dateTo }}" class="rounded-lg border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500">
                    </div>
                    <button class="rounded-lg bg-amber-600 px-4 py-2 text-sm font-semibold text-white hover:bg-amber-700" onclick="return confirm('Generate payroll dari attendance yang sudah checkout pada rentang tanggal ini? Data yang sudah ada tidak ditimpa.');">Generate Payroll</button>
                </form>
            </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
            <div class="rounded-xl border border-slate-200 bg-white p-4"><p class="text-sm text-slate-500">Jumlah Baris</p><p class="mt-1 text-2xl font-bold text-slate-900">{{ $summary['count'] }}</p></div>
            <div class="rounded-xl border border-slate-200 bg-white p-4"><p class="text-sm text-slate-500">Total Tagihan ke Agency</p><p class="mt-1 text-2xl font-bold text-amber-700">Rp {{ number_format($summary['client_total'], 0, ',', '.') }}</p></div>
            <div class="rounded-xl border border-slate-200 bg-white p-4"><p class="text-sm text-slate-500">Belum Diproses</p><p class="mt-1 text-2xl font-bold text-slate-900">{{ $summary['eligible_unprocessed'] }}</p><p class="text-[11px] text-slate-500 mt-1">Attendance checkout tapi belum masuk payroll (sesuai filter tanggal)</p></div>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-4">
            <form method="GET" class="grid grid-cols-1 sm:grid-cols-4 gap-3">
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Dari Tanggal</label>
                    <input type="date" name="date_from" value="{{ $dateFrom }}" class="w-full rounded-lg border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Sampai Tanggal</label>
                    <input type="date" name="date_to" value="{{ $dateTo }}" class="w-full rounded-lg border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Status</label>
                    <select name="status" class="w-full rounded-lg border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500">
                        <option value="">Semua</option>
                        @foreach (['draft'=>'Draft','finalized'=>'Finalized','paid'=>'Paid'] as $v=>$l)
                            <option value="{{ $v }}" @selected($status===$v)>{{ $l }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="flex items-end gap-2">
                    <button class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white">Filter</button>
                    <a href="{{ route('payrolls.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700">Reset</a>
                    <a href="{{ route('payrolls.export', request()->query()) }}" class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-medium text-white hover:bg-emerald-700">Download Excel</a>
                </div>
            </form>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-4 py-3 text-left font-semibold text-slate-600">Tanggal</th>
                            <th class="px-4 py-3 text-left font-semibold text-slate-600">Pekerja</th>
                            <th class="px-4 py-3 text-left font-semibold text-slate-600">Divisi</th>
                            <th class="px-4 py-3 text-left font-semibold text-slate-600">Aktual</th>
                            <th class="px-4 py-3 text-right font-semibold text-slate-600">Base 9 Jam</th>
                            <th class="px-4 py-3 text-right font-semibold text-slate-600">OT</th>
                            <th class="px-4 py-3 text-right font-semibold text-slate-600">Admin</th>
                            <th class="px-4 py-3 text-right font-semibold text-slate-600">Total Tagihan</th>
                            <th class="px-4 py-3 text-left font-semibold text-slate-600">Status</th>
                            <th class="px-4 py-3 text-right font-semibold text-slate-600">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($payrolls as $p)
                            <tr>
                                <td class="px-4 py-3 text-slate-700 whitespace-nowrap">{{ $p->work_date?->format('d M Y') }}</td>
                                <td class="px-4 py-3 text-slate-900 font-medium">{{ $p->employee?->full_name ?? '-' }}<div class="text-[11px] text-slate-400">{{ $p->employee?->employee_code }}</div></td>
                                <td class="px-4 py-3 text-slate-700">{{ $p->division?->name ?? '-' }}</td>
                                <td class="px-4 py-3 text-slate-700 whitespace-nowrap">
                                    {{ $p->check_in_at?->format('H:i') }} - {{ $p->check_out_at?->format('H:i') }}
                                    <div class="text-[11px] text-slate-400">{{ floor($p->actual_work_minutes/60) }}j {{ $p->actual_work_minutes%60 }}m {{ $p->is_night_shift ? '(malam)' : '(siang)' }}</div>
                                </td>
                                <td class="px-4 py-3 text-right text-slate-700">Rp {{ number_format($p->client_base_amount, 0, ',', '.') }}</td>
                                <td class="px-4 py-3 text-right text-slate-700">Rp {{ number_format($p->client_ot_amount, 0, ',', '.') }}<div class="text-[11px] text-slate-400">{{ $p->client_ot_hours }} jam x Rp {{ number_format($p->client_ot_rate,0,',','.') }}</div></td>
                                <td class="px-4 py-3 text-right text-slate-700">Rp {{ number_format($p->client_admin_fee, 0, ',', '.') }}</td>
                                <td class="px-4 py-3 text-right font-semibold text-slate-900">Rp {{ number_format($p->client_total_amount, 0, ',', '.') }}</td>
                                <td class="px-4 py-3"><span class="inline-flex rounded-full border px-2.5 py-1 text-xs font-medium {{ $p->status === 'paid' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : ($p->status === 'finalized' ? 'bg-blue-50 text-blue-700 border-blue-200' : 'bg-slate-100 text-slate-700 border-slate-200') }}">{{ ucfirst($p->status) }}</span></td>
                                <td class="px-4 py-3 text-right"><a href="{{ route('payrolls.show', $p) }}" class="text-amber-700 hover:text-amber-800 font-medium">Detail</a></td>
                            </tr>
                        @empty
                            <tr><td colspan="10" class="px-4 py-10 text-center text-slate-500">Belum ada payroll. Generate dari attendance yang sudah checkout.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if ($payrolls->hasPages())
                <div class="px-4 py-3 border-t border-slate-200">{{ $payrolls->links() }}</div>
            @endif
        </div>
    </div>
</x-admin-layout>