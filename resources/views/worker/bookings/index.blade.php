<x-admin-layout title="Booking Slot">
    <div class="space-y-4">
        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <h2 class="font-semibold text-slate-900">Ambil Slot Kerja</h2>
            <p class="text-sm text-slate-600 mt-1">Pilih divisi & jam yang tersedia. Sistem akan mengisi kuota secara otomatis (tanpa perlu pilih nomor slot).</p>
            @if (!$employee)
                <div class="mt-3 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                    Akun Anda belum terhubung ke data pekerja. Hubungi Admin/Recruitment agar bisa booking slot.
                </div>
            @endif
        </div>

        @if ($employee)
            <div class="rounded-xl border border-slate-200 bg-white p-5">
                <h3 class="font-semibold text-slate-900 mb-3">Jadwal Saya (Aktif)</h3>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50">
                            <tr>
                                <th class="px-3 py-2 text-left font-semibold text-slate-600">Tanggal</th>
                                <th class="px-3 py-2 text-left font-semibold text-slate-600">Jam Masuk</th>
                                <th class="px-3 py-2 text-left font-semibold text-slate-600">Divisi</th>
                                <th class="px-3 py-2 text-left font-semibold text-slate-600">Lokasi</th>
                                <th class="px-3 py-2 text-left font-semibold text-slate-600">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($myAssignments as $a)
                                <tr>
                                    <td class="px-3 py-2 text-slate-700 whitespace-nowrap">{{ $a->work_date?->format('d M Y') }}</td>
                                    <td class="px-3 py-2 text-slate-700 whitespace-nowrap">{{ \Illuminate\Support\Str::of($a->start_time)->substr(0,5) }}</td>
                                    <td class="px-3 py-2 text-slate-700">{{ $a->slot?->division?->name ?? '-' }}</td>
                                    <td class="px-3 py-2 text-slate-700">{{ $a->slot?->location?->name ?? '-' }}</td>
                                    <td class="px-3 py-2"><span class="inline-flex rounded-full border px-2.5 py-1 text-xs font-medium bg-emerald-50 text-emerald-700 border-emerald-200">{{ ucfirst($a->status) }}</span></td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="px-3 py-6 text-center text-slate-500">Belum ada jadwal aktif.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endif

        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <div class="flex flex-col sm:flex-row sm:items-end sm:justify-between gap-3 mb-4">
                <div>
                    <h3 class="font-semibold text-slate-900">Slot Tersedia</h3>
                    <p class="text-xs text-slate-500 mt-1">Tampilan dikelompokkan per divisi & jam masuk. Sisa kuota otomatis berkurang saat ada yang booking.</p>
                </div>
                <form method="GET" class="flex gap-2 items-end">
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Tanggal Kerja</label>
                        <input type="date" name="work_date" value="{{ $workDate }}" class="rounded-lg border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500">
                    </div>
                    <button class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white">Filter</button>
                    <a href="{{ route('worker.slots.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700">Reset</a>
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-3 py-2 text-left font-semibold text-slate-600">Tanggal</th>
                            <th class="px-3 py-2 text-left font-semibold text-slate-600">Jam Masuk</th>
                            <th class="px-3 py-2 text-left font-semibold text-slate-600">Divisi</th>
                            <th class="px-3 py-2 text-left font-semibold text-slate-600">Lokasi</th>
                            <th class="px-3 py-2 text-left font-semibold text-slate-600">Sisa Kuota</th>
                            <th class="px-3 py-2 text-left font-semibold text-slate-600">Catatan</th>
                            <th class="px-3 py-2 text-right font-semibold text-slate-600">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($openGroups as $group)
                            <tr>
                                <td class="px-3 py-2 text-slate-700 whitespace-nowrap">{{ \Illuminate\Support\Carbon::parse($group->work_date)->format('d M Y') }}</td>
                                <td class="px-3 py-2 font-medium text-slate-900 whitespace-nowrap">{{ \Illuminate\Support\Str::of($group->start_time)->substr(0,5) }}</td>
                                <td class="px-3 py-2 text-slate-700">{{ $group->division_name }}</td>
                                <td class="px-3 py-2 text-slate-700">{{ $group->location_name }}</td>
                                <td class="px-3 py-2">
                                    <span class="inline-flex rounded-full border px-2.5 py-1 text-xs font-medium {{ (int) $group->open_slots <= 2 ? 'bg-amber-50 text-amber-700 border-amber-200' : 'bg-emerald-50 text-emerald-700 border-emerald-200' }}">
                                        Sisa {{ $group->open_slots }}
                                    </span>
                                </td>
                                <td class="px-3 py-2 text-slate-500">{{ $group->special_notes ?: '-' }}</td>
                                <td class="px-3 py-2 text-right">
                                    @if ($employee && (int) $group->open_slots > 0)
                                        <form method="POST" action="{{ route('worker.slots.book', $group->manpower_request_item_id) }}" onsubmit="return confirm('Ambil 1 slot {{ $group->division_name }} jam {{ \Illuminate\Support\Str::of($group->start_time)->substr(0,5) }}?');">
                                            @csrf
                                            <button class="rounded-lg bg-amber-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-amber-700">Ambil Slot</button>
                                        </form>
                                    @else
                                        <span class="text-xs text-slate-400">Habis</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-3 py-8 text-center text-slate-500">Tidak ada slot open saat ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-admin-layout>