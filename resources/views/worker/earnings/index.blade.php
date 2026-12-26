<x-admin-layout title="Pendapatan Saya">
    <div class="space-y-4">
        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <h2 class="font-semibold text-slate-900">Pendapatan Saya</h2>
            <p class="text-sm text-slate-600 mt-1">Hanya menampilkan pendapatan milik Anda. Tarif client/margin tidak ditampilkan.</p>
            @if (!$employee)
                <div class="mt-3 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">Akun Anda belum terhubung ke data pekerja.</div>
            @endif
        </div>

        @if ($employee)
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div class="rounded-xl border border-slate-200 bg-white p-4"><p class="text-sm text-slate-500">Total Slip</p><p class="mt-1 text-2xl font-bold text-slate-900">{{ $summary['count'] }}</p></div>
                <div class="rounded-xl border border-slate-200 bg-white p-4"><p class="text-sm text-slate-500">Total Pendapatan</p><p class="mt-1 text-2xl font-bold text-emerald-700">Rp {{ number_format($summary['total'], 0, ',', '.') }}</p></div>
            </div>

            <div class="rounded-xl border border-slate-200 bg-white overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50">
                            <tr>
                                <th class="px-4 py-3 text-left font-semibold text-slate-600">Tanggal</th>
                                <th class="px-4 py-3 text-left font-semibold text-slate-600">Divisi</th>
                                <th class="px-4 py-3 text-left font-semibold text-slate-600">Jam Aktual</th>
                                <th class="px-4 py-3 text-right font-semibold text-slate-600">Base</th>
                                <th class="px-4 py-3 text-right font-semibold text-slate-600">OT</th>
                                <th class="px-4 py-3 text-right font-semibold text-slate-600">Total</th>
                                <th class="px-4 py-3 text-left font-semibold text-slate-600">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($payrolls as $p)
                                <tr>
                                    <td class="px-4 py-3 text-slate-700 whitespace-nowrap">{{ $p->work_date?->format('d M Y') }}</td>
                                    <td class="px-4 py-3 text-slate-700">{{ $p->division?->name ?? '-' }}</td>
                                    <td class="px-4 py-3 text-slate-700 whitespace-nowrap">{{ $p->check_in_at?->format('H:i') }} - {{ $p->check_out_at?->format('H:i') }}<div class="text-[11px] text-slate-400">{{ floor($p->actual_work_minutes/60) }}j {{ $p->actual_work_minutes%60 }}m</div></td>
                                    <td class="px-4 py-3 text-right text-slate-700">Rp {{ number_format($p->worker_base_amount,0,',','.') }}</td>
                                    <td class="px-4 py-3 text-right text-slate-700">Rp {{ number_format($p->worker_ot_amount,0,',','.') }} <div class="text-[11px] text-slate-400">{{ $p->worker_ot_hours }} jam</div></td>
                                    <td class="px-4 py-3 text-right font-semibold text-slate-900">Rp {{ number_format($p->worker_total_amount,0,',','.') }}</td>
                                    <td class="px-4 py-3"><span class="inline-flex rounded-full border px-2.5 py-1 text-xs font-medium {{ $p->status === 'paid' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : ($p->status === 'finalized' ? 'bg-blue-50 text-blue-700 border-blue-200' : 'bg-slate-100 text-slate-700 border-slate-200') }}">{{ ucfirst($p->status) }}</span></td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="px-4 py-10 text-center text-slate-500">Belum ada data pendapatan.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($payrolls->hasPages())
                    <div class="px-4 py-3 border-t border-slate-200">{{ $payrolls->links() }}</div>
                @endif
            </div>
        @endif
    </div>
</x-admin-layout>