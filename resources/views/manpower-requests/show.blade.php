<x-admin-layout title="Detail Manpower Request">
    <div class="mb-4 flex items-center justify-between gap-3">
        <a href="{{ route('manpower-requests.index') }}" class="text-sm text-amber-700 hover:text-amber-800">&larr; Kembali</a>
        <span class="inline-flex rounded-full border px-2.5 py-1 text-xs font-medium {{ $manpowerRequest->status === 'published' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : ($manpowerRequest->status === 'draft' ? 'bg-amber-50 text-amber-700 border-amber-200' : 'bg-slate-100 text-slate-700 border-slate-200') }}">
            {{ ucfirst($manpowerRequest->status) }}
        </span>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-4 mb-4">
        <div class="lg:col-span-2 rounded-xl border border-slate-200 bg-white p-5">
            <div class="flex items-start justify-between gap-3 mb-3">
                <h2 class="font-semibold text-slate-900">Informasi Request</h2>
                @if ($manpowerRequest->status === 'draft')
                    <form method="POST" action="{{ route('manpower-requests.destroy', $manpowerRequest) }}" onsubmit="return confirm('Hapus request draft ini? Data item di dalamnya juga akan dihapus.');">
                        @csrf
                        @method('DELETE')
                        <button class="rounded-lg border border-red-200 px-3 py-1.5 text-xs font-semibold text-red-700 hover:bg-red-50">Hapus Draft</button>
                    </form>
                @endif
            </div>
            <dl class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-sm">
                <div><dt class="text-slate-500">Lokasi</dt><dd class="font-medium text-slate-900">{{ $manpowerRequest->location?->name }}</dd></div>
                <div><dt class="text-slate-500">Diminta Oleh (HRD)</dt><dd class="font-medium text-slate-900">{{ $manpowerRequest->requested_by_name ?: '-' }}</dd></div>
                <div><dt class="text-slate-500">Tanggal Request Diterima</dt><dd class="font-medium text-slate-900">{{ $manpowerRequest->request_date?->format('d M Y') }}</dd></div>
                <div><dt class="text-slate-500">Tanggal Kerja</dt><dd class="font-medium text-slate-900">{{ $manpowerRequest->work_date?->format('d M Y') }}</dd></div>
                <div class="sm:col-span-2"><dt class="text-slate-500">Catatan</dt><dd class="font-medium text-slate-900">{{ $manpowerRequest->notes ?: '-' }}</dd></div>
            </dl>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <h2 class="font-semibold text-slate-900 mb-3">Ringkasan Slot</h2>
            <div class="space-y-2 text-sm">
                <div class="flex justify-between"><span class="text-slate-600">Total slot</span><span class="font-semibold">{{ $slotSummary['total'] }}</span></div>
                <div class="flex justify-between"><span class="text-slate-600">Open</span><span class="font-semibold text-amber-600">{{ $slotSummary['open'] }}</span></div>
                <div class="flex justify-between"><span class="text-slate-600">Filled</span><span class="font-semibold text-emerald-600">{{ $slotSummary['filled'] }}</span></div>
            </div>
            @if (!in_array($manpowerRequest->status, ['cancelled','closed'], true))
                <form method="POST" action="{{ route('manpower-requests.publish', $manpowerRequest) }}" class="mt-4" onsubmit="return confirm('Generate slot dari item request? Slot yang sudah ada tidak akan diduplikasi.');">
                    @csrf
                    <button class="w-full rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700">Generate / Publish Slot</button>
                </form>
                <p class="mt-2 text-xs text-slate-500">Aman dijalankan ulang (idempotent). Slot dibuat 1 row per posisi.</p>
            @endif
        </div>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-4">
        <div class="xl:col-span-1 rounded-xl border border-slate-200 bg-white p-5">
            <h2 class="font-semibold text-slate-900 mb-3">Tambah Item Kebutuhan</h2>
            @if (!in_array($manpowerRequest->status, ['cancelled','closed'], true))
                <form method="POST" action="{{ route('manpower-requests.items.store', $manpowerRequest) }}" class="space-y-3">
                    @csrf
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Divisi</label>
                        <select name="division_id" required class="w-full rounded-lg border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500">
                            <option value="">Pilih divisi</option>
                            @foreach ($divisions as $division)
                                <option value="{{ $division->id }}" @selected(old('division_id') == $division->id)>{{ $division->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Jam Masuk <span class="text-red-500">*</span></label>
                        <input type="time" name="start_time" value="{{ old('start_time') }}" required class="w-full rounded-lg border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500">
                        <p class="mt-1 text-[11px] text-slate-500">Jam selesai aktual dicatat saat checkout (Tahap 6). Estimasi 9 jam hanya dipakai internal untuk validasi bentrok, bukan dasar payroll.</p>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Jumlah Pekerja</label>
                        <input type="number" min="1" max="200" name="required_qty" value="{{ old('required_qty', 1) }}" required class="w-full rounded-lg border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Catatan Khusus</label>
                        <input type="text" name="special_notes" value="{{ old('special_notes') }}" class="w-full rounded-lg border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500" placeholder="Opsional">
                    </div>
                    <button class="w-full rounded-lg bg-amber-600 px-4 py-2 text-sm font-semibold text-white hover:bg-amber-700">Tambah Item</button>
                </form>
                @if($manpowerRequest->status === 'published')
                    <p class="mt-2 text-xs text-slate-500">Request sudah published. Anda tetap bisa menambah item untuk kebutuhan mendadak, lalu klik Generate/Publish Slot lagi (idempotent, tidak menghapus booking existing).</p>
                @endif
            @else
                <p class="text-sm text-slate-500">Request sudah {{ $manpowerRequest->status }}.</p>
            @endif
        </div>

        <div class="xl:col-span-2 rounded-xl border border-slate-200 bg-white overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200">
                <h2 class="font-semibold text-slate-900">Item Kebutuhan</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-4 py-3 text-left font-semibold text-slate-600">Divisi</th>
                            <th class="px-4 py-3 text-left font-semibold text-slate-600">Jam</th>
                            <th class="px-4 py-3 text-left font-semibold text-slate-600">Qty</th>
                            <th class="px-4 py-3 text-left font-semibold text-slate-600">Slot Terbuat</th>
                            <th class="px-4 py-3 text-left font-semibold text-slate-600">Catatan</th>
                            <th class="px-4 py-3 text-right font-semibold text-slate-600">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($manpowerRequest->items as $item)
                            <tr>
                                <td class="px-4 py-3 font-medium text-slate-900">{{ $item->division?->name }}</td>
                                <td class="px-4 py-3 text-slate-700 whitespace-nowrap">{{ \Illuminate\Support\Str::of($item->start_time)->substr(0,5) }} - {{ \Illuminate\Support\Str::of($item->end_time)->substr(0,5) }}</td>
                                <td class="px-4 py-3 text-slate-700">{{ $item->required_qty }}</td>
                                <td class="px-4 py-3 text-slate-700">{{ $item->slots->count() }}</td>
                                <td class="px-4 py-3 text-slate-700">{{ $item->special_notes ?: '-' }}</td>
                                <td class="px-4 py-3 text-right">
                                    @if ($manpowerRequest->status === 'draft')
                                        <form method="POST" action="{{ route('manpower-requests.items.destroy', [$manpowerRequest, $item]) }}" onsubmit="return confirm('Hapus item ini?');">
                                            @csrf
                                            @method('DELETE')
                                            <button class="text-red-600 hover:text-red-700 font-medium">Hapus</button>
                                        </form>
                                    @else
                                        <span class="text-slate-400">-</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-4 py-8 text-center text-slate-500">Belum ada item. Tambahkan kebutuhan divisi.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    @if ($manpowerRequest->items->flatMap->slots->isNotEmpty())
        <div class="mt-4 rounded-xl border border-slate-200 bg-white overflow-hidden">
            <div class="px-5 py-4 border-b border-slate-200">
                <h2 class="font-semibold text-slate-900">Slot yang Sudah Digenerate</h2>
                <p class="text-xs text-slate-500 mt-1">1 slot = 1 posisi pekerja. Kapasitas tidak bertambah saat replacement.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-4 py-3 text-left font-semibold text-slate-600">Divisi</th>
                            <th class="px-4 py-3 text-left font-semibold text-slate-600">Jam</th>
                            <th class="px-4 py-3 text-left font-semibold text-slate-600">Slot</th>
                            <th class="px-4 py-3 text-left font-semibold text-slate-600">Status</th>
                            <th class="px-4 py-3 text-left font-semibold text-slate-600">Pekerja (Aktif)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($manpowerRequest->items as $item)
                            @foreach ($item->slots->sortBy('slot_no') as $slot)
                                <tr>
                                    <td class="px-4 py-3 text-slate-700">{{ $item->division?->name }}</td>
                                    <td class="px-4 py-3 text-slate-700 whitespace-nowrap">{{ \Illuminate\Support\Str::of($slot->start_time)->substr(0,5) }} - {{ \Illuminate\Support\Str::of($slot->end_time)->substr(0,5) }}</td>
                                    <td class="px-4 py-3 text-slate-700">#{{ $slot->slot_no }}</td>
                                    <td class="px-4 py-3">
                                        <span class="inline-flex rounded-full border px-2.5 py-1 text-xs font-medium {{ $slot->status === 'open' ? 'bg-amber-50 text-amber-700 border-amber-200' : ($slot->status === 'filled' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-slate-100 text-slate-700 border-slate-200') }}">{{ ucfirst($slot->status) }}</span>
                                    </td>
                                    <td class="px-4 py-3 text-slate-700">{{ $slot->currentAssignment?->employee?->full_name ?? '-' }}</td>
                                </tr>
                            @endforeach
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
</x-admin-layout>