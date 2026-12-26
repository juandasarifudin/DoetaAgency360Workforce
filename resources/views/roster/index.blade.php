<x-admin-layout title="Roster / Slot">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-4">
        <div>
            <p class="text-sm text-slate-600">Monitoring slot dan roster per tanggal kerja. Slot terisi ditampilkan lebih dulu agar mudah dicek.</p>
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-4">
        <div class="rounded-xl border border-slate-200 bg-white p-4"><p class="text-sm text-slate-500">Total Slot</p><p class="mt-1 text-2xl font-bold text-slate-900">{{ $summary['total'] }}</p></div>
        <div class="rounded-xl border border-slate-200 bg-white p-4"><p class="text-sm text-slate-500">Open</p><p class="mt-1 text-2xl font-bold text-amber-600">{{ $summary['open'] }}</p></div>
        <div class="rounded-xl border border-slate-200 bg-white p-4"><p class="text-sm text-slate-500">Filled</p><p class="mt-1 text-2xl font-bold text-emerald-600">{{ $summary['filled'] }}</p></div>
    </div>

    <div class="rounded-xl border border-slate-200 bg-white p-4 mb-4">
        <form method="GET" class="flex flex-col sm:flex-row gap-3 sm:items-end">
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Tanggal Kerja</label>
                <input type="date" name="work_date" value="{{ $workDate }}" class="rounded-lg border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500">
            </div>
            <button class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white">Tampilkan</button>
        </form>
        @if ($requestsForDate->whereNotNull('roster_sent_at')->isNotEmpty())
            <p class="mt-3 text-xs text-amber-700">Roster tanggal ini sudah pernah dikirim ke HRD. Perubahan setelah ini harus diperlakukan sebagai revisi roster (tercatat).</p>
        @endif

        @if ($requestsForDate->isNotEmpty())
            <div class="mt-3 space-y-2">
                @foreach ($requestsForDate as $mr)
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 text-xs border border-slate-100 rounded-lg px-3 py-2">
                        <div class="text-slate-600">
                            <span class="font-medium text-slate-800">MR #{{ $mr->id }}</span>
                            <span class="mx-1">·</span>
                            <span>{{ ucfirst($mr->status) }}</span>
                            <span class="mx-1">·</span>
                            <span>Roster ke HRD: {{ $mr->roster_sent_at?->format('d M Y H:i') ?? 'belum' }}</span>
                        </div>
                        @if (auth()->user()?->hasRole(\App\Enums\UserRole::SUPER_ADMIN, \App\Enums\UserRole::ADMIN, \App\Enums\UserRole::RECRUITMENT))
                            <form method="POST" action="{{ route('roster.requests.mark-sent', $mr) }}">
                                @csrf
                                <button class="rounded-md border border-slate-300 px-2.5 py-1.5 text-[11px] font-medium text-slate-700 hover:bg-slate-50">
                                    {{ $mr->roster_sent_at ? 'Tandai Terkirim (sudah)' : 'Tandai Roster Terkirim ke HRD' }}
                                </button>
                            </form>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    <div class="rounded-xl border border-slate-200 bg-white overflow-hidden mb-4">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="px-4 py-3 text-left font-semibold text-slate-600">Tanggal</th>
                        <th class="px-4 py-3 text-left font-semibold text-slate-600">Divisi</th>
                        <th class="px-4 py-3 text-left font-semibold text-slate-600">Jam</th>
                        <th class="px-4 py-3 text-left font-semibold text-slate-600">Slot</th>
                        <th class="px-4 py-3 text-left font-semibold text-slate-600">Status</th>
                        <th class="px-4 py-3 text-left font-semibold text-slate-600">Pekerja Aktif</th>
                        <th class="px-4 py-3 text-left font-semibold text-slate-600">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($slots as $slot)
                        @php $current = $slot->currentAssignment; @endphp
                        <tr class="align-top {{ $slot->status === 'filled' ? 'bg-emerald-50/30' : '' }}">
                            <td class="px-4 py-3 text-slate-700 whitespace-nowrap">{{ $slot->work_date?->format('d M Y') }}</td>
                            <td class="px-4 py-3 font-medium text-slate-900">{{ $slot->division?->name }}</td>
                            <td class="px-4 py-3 text-slate-700 whitespace-nowrap">{{ \Illuminate\Support\Str::of($slot->start_time)->substr(0,5) }} - {{ $slot->end_time ? \Illuminate\Support\Str::of($slot->end_time)->substr(0,5) : 'checkout' }}</td>
                            <td class="px-4 py-3 text-slate-700">#{{ $slot->slot_no }} <div class="text-[11px] text-slate-400">MR #{{ $slot->item?->manpower_request_id }}</div></td>
                            <td class="px-4 py-3">
                                <span class="inline-flex rounded-full border px-2.5 py-1 text-xs font-medium {{ $slot->status === 'open' ? 'bg-amber-50 text-amber-700 border-amber-200' : ($slot->status === 'filled' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-slate-100 text-slate-700 border-slate-200') }}">{{ ucfirst($slot->status) }}</span>
                            </td>
                            <td class="px-4 py-3 text-slate-700">
                                {{ $current?->employee?->full_name ?? '-' }}
                                @if($current)
                                    <div class="text-[11px] text-slate-400">{{ $current->employee?->employee_code }} · {{ ucfirst($current->status) }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                @if (auth()->user()?->hasRole(\App\Enums\UserRole::SUPER_ADMIN, \App\Enums\UserRole::ADMIN, \App\Enums\UserRole::RECRUITMENT) && $current && in_array($current->status, ['booked','confirmed'], true))
                                    <details>
                                        <summary class="cursor-pointer text-amber-700 hover:text-amber-800 font-medium">Ganti</summary>
                                        <form method="POST" action="{{ route('roster.slots.replace', $slot) }}" class="mt-2 space-y-2 min-w-[220px]">
                                            @csrf
                                            <select name="replacement_employee_id" required class="w-full rounded-lg border-slate-300 text-xs focus:border-amber-500 focus:ring-amber-500">
                                                <option value="">Pilih pekerja pengganti</option>
                                                @foreach ($employees as $emp)
                                                    @if ($emp->id !== $current->employee_id)
                                                        <option value="{{ $emp->id }}">{{ $emp->full_name }} ({{ $emp->employee_code }})</option>
                                                    @endif
                                                @endforeach
                                            </select>
                                            <input type="text" name="reason" required maxlength="255" placeholder="Alasan penggantian" class="w-full rounded-lg border-slate-300 text-xs focus:border-amber-500 focus:ring-amber-500">
                                            <button class="rounded-lg bg-amber-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-amber-700" onclick="return confirm('Ganti pekerja pada slot ini? Riwayat akan disimpan.');">Simpan Penggantian</button>
                                        </form>
                                    </details>
                                @elseif($current)
                                    <span class="text-xs text-slate-400">Terkunci</span>
                                @else
                                    <span class="text-xs text-slate-400">-</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-10 text-center text-slate-500">Belum ada slot untuk tanggal ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($slots->hasPages())
            <div class="px-4 py-3 border-t border-slate-200">{{ $slots->links() }}</div>
        @endif
    </div>

    <div class="rounded-xl border border-slate-200 bg-white overflow-hidden">
        <div class="px-5 py-4 border-b border-slate-200">
            <h2 class="font-semibold text-slate-900">Riwayat Perubahan Roster (Terbaru)</h2>
            <p class="text-xs text-slate-500 mt-1">Perubahan penggantian/cancel tercatat. Jika roster sudah dikirim ke HRD, perubahan ini menjadi revisi.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="px-4 py-3 text-left font-semibold text-slate-600">Waktu</th>
                        <th class="px-4 py-3 text-left font-semibold text-slate-600">Tipe</th>
                        <th class="px-4 py-3 text-left font-semibold text-slate-600">Slot</th>
                        <th class="px-4 py-3 text-left font-semibold text-slate-600">Dari</th>
                        <th class="px-4 py-3 text-left font-semibold text-slate-600">Ke</th>
                        <th class="px-4 py-3 text-left font-semibold text-slate-600">Alasan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($revisions as $rev)
                        <tr>
                            <td class="px-4 py-3 text-slate-700 whitespace-nowrap">{{ $rev->changed_at?->format('d M Y H:i') }}</td>
                            <td class="px-4 py-3 text-slate-700">{{ $rev->change_type }}</td>
                            <td class="px-4 py-3 text-slate-700">{{ $rev->slot?->division?->name ? $rev->slot->division->name.' #'.$rev->slot->slot_no : '-' }}</td>
                            <td class="px-4 py-3 text-slate-700">{{ $rev->oldEmployee?->full_name ?? '-' }}</td>
                            <td class="px-4 py-3 text-slate-700">{{ $rev->newEmployee?->full_name ?? '-' }}</td>
                            <td class="px-4 py-3 text-slate-700">{{ $rev->reason ?: '-' }} @if($rev->notes)<span class="text-amber-700">({{ $rev->notes }})</span>@endif</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-8 text-center text-slate-500">Belum ada perubahan roster.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-admin-layout>