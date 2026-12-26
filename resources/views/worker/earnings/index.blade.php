<x-admin-layout title="Pendapatan Saya">
    <div class="space-y-4">
        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <h2 class="font-semibold text-slate-900">Pendapatan Saya</h2>
            <p class="text-sm text-slate-600 mt-1">Hanya menampilkan pendapatan milik Anda. Tarif client/margin tidak ditampilkan. Biaya administrasi transfer dipotong sekali per transaksi gajian (bukan per hari kerja).</p>
            @if (!$employee)
                <div class="mt-3 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">Akun Anda belum terhubung ke data pekerja.</div>
            @endif
        </div>

        @if ($employee)
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <div class="rounded-xl border border-slate-200 bg-white p-4"><p class="text-sm text-slate-500">Total Slip</p><p class="mt-1 text-2xl font-bold text-slate-900">{{ $summary['count'] }}</p></div>
                <div class="rounded-xl border border-slate-200 bg-white p-4"><p class="text-sm text-slate-500">THP Bruto</p><p class="mt-1 text-2xl font-bold text-slate-900">Rp {{ number_format($summary['gross'], 0, ',', '.') }}</p></div>
                <div class="rounded-xl border border-rose-200 bg-rose-50 p-4"><p class="text-sm text-rose-700">Biaya Administrasi Transfer</p><p class="mt-1 text-2xl font-bold text-rose-700">Rp {{ number_format($summary['fee'], 0, ',', '.') }}</p></div>
                <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4"><p class="text-sm text-emerald-700">THP Bersih</p><p class="mt-1 text-2xl font-bold text-emerald-700">Rp {{ number_format($summary['net'], 0, ',', '.') }}</p></div>
            </div>

            <div class="rounded-xl border border-slate-200 bg-white overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100">
                    <h3 class="font-semibold text-slate-900">Rincian Transaksi Gajian</h3>
                    <p class="text-xs text-slate-500 mt-0.5">Biaya transfer dikenakan satu kali untuk setiap transaksi pembayaran.</p>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50">
                            <tr>
                                <th class="px-4 py-3 text-left font-semibold text-slate-600">Transaksi / Periode</th>
                                <th class="px-4 py-3 text-left font-semibold text-slate-600">Bank</th>
                                <th class="px-4 py-3 text-right font-semibold text-slate-600">THP Bruto</th>
                                <th class="px-4 py-3 text-right font-semibold text-slate-600">Biaya Administrasi Transfer</th>
                                <th class="px-4 py-3 text-right font-semibold text-slate-600">THP Bersih</th>
                                <th class="px-4 py-3 text-left font-semibold text-slate-600">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($transactions as $tx)
                                <tr>
                                    <td class="px-4 py-3 text-slate-900 font-medium">{{ $tx['batch_code'] ?? 'Pembayaran Tunggal' }}<div class="text-[11px] text-slate-400">{{ $tx['period'] }} &middot; {{ $tx['slip_count'] }} slip</div></td>
                                    <td class="px-4 py-3 text-slate-700">{{ $tx['bank_name'] ?? '-' }}</td>
                                    <td class="px-4 py-3 text-right text-slate-700">Rp {{ number_format($tx['gross'],0,',','.') }}</td>
                                    <td class="px-4 py-3 text-right text-rose-700">Rp {{ number_format($tx['fee'],0,',','.') }}</td>
                                    <td class="px-4 py-3 text-right font-semibold text-emerald-700">Rp {{ number_format($tx['net'],0,',','.') }}</td>
                                    <td class="px-4 py-3"><span class="inline-flex rounded-full border px-2.5 py-1 text-xs font-medium {{ $tx['status'] === 'paid' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-slate-100 text-slate-700 border-slate-200' }}">{{ ucfirst($tx['status']) }}</span></td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="px-4 py-10 text-center text-slate-500">Belum ada transaksi gajian.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="rounded-xl border border-slate-200 bg-white overflow-hidden">
                <div class="px-5 py-4 border-b border-slate-100">
                    <h3 class="font-semibold text-slate-900">Rincian Slip Harian</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50">
                            <tr>
                                <th class="px-4 py-3 text-left font-semibold text-slate-600">Tanggal</th>
                                <th class="px-4 py-3 text-left font-semibold text-slate-600">Divisi</th>
                                <th class="px-4 py-3 text-left font-semibold text-slate-600">Jam Aktual</th>
                                <th class="px-4 py-3 text-right font-semibold text-slate-600">Base</th>
                                <th class="px-4 py-3 text-right font-semibold text-slate-600">OT</th>
                                <th class="px-4 py-3 text-right font-semibold text-slate-600">THP Harian</th>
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
