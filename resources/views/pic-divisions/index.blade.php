<x-admin-layout title="Parameter Divisi PIC">
    <div class="max-w-3xl space-y-4">
        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <h1 class="text-lg font-semibold text-slate-900">Parameter Divisi PIC (Super Admin)</h1>
                    <p class="text-sm text-slate-600 mt-1">Daftar nama divisi yang dapat dipilih saat Super Admin membuat user PIC. Divisi dapat ditambah atau dihilangkan kapan saja.</p>
                </div>
                <a href="{{ route('users.create') }}" class="text-sm text-amber-700 hover:text-amber-800 whitespace-nowrap">+ Tambah User</a>
            </div>
        </div>

        <form method="POST" action="{{ route('pic-divisions.store') }}" class="rounded-xl border border-slate-200 bg-white p-5 flex flex-col sm:flex-row gap-3 items-end">
            @csrf
            <div class="flex-1 w-full">
                <label class="block text-sm font-medium text-slate-700 mb-1">Nama Divisi Baru <span class="text-red-500">*</span></label>
                <input type="text" name="name" value="{{ old('name') }}" required minlength="2" maxlength="120"
                    placeholder="Contoh: Housekeeping, Front Office, F&B"
                    class="w-full rounded-lg border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500">
            </div>
            <label class="flex items-center gap-2 text-sm text-slate-700 pb-2">
                <input type="hidden" name="is_active" value="0">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', true)) class="rounded border-slate-300 text-amber-600 focus:ring-amber-500">
                Aktif
            </label>
            <button type="submit" class="rounded-lg bg-amber-600 px-4 py-2 text-sm font-semibold text-white hover:bg-amber-700 whitespace-nowrap">Tambah Divisi</button>
        </form>

        <div class="rounded-xl border border-slate-200 bg-white overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-4 py-3 text-left font-semibold text-slate-600">Nama Divisi</th>
                            <th class="px-4 py-3 text-left font-semibold text-slate-600">Status</th>
                            <th class="px-4 py-3 text-right font-semibold text-slate-600">PIC Terhubung</th>
                            <th class="px-4 py-3 text-right font-semibold text-slate-600">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($divisions as $division)
                            <tr>
                                <td class="px-4 py-3 font-medium text-slate-900">{{ $division->name }}</td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex rounded-full border px-2.5 py-1 text-xs font-medium {{ $division->is_active ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-slate-100 text-slate-600 border-slate-200' }}">{{ $division->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                                </td>
                                <td class="px-4 py-3 text-right text-slate-700">{{ $division->users_count }}</td>
                                <td class="px-4 py-3 text-right">
                                    <form method="POST" action="{{ route('pic-divisions.destroy', $division) }}" onsubmit="return confirm('Hilangkan divisi {{ addslashes($division->name) }}? @if ($division->users_count > 0) {{ $division->users_count }} user PIC akan kehilangan penugasan divisi dan perlu ditugaskan ulang. @endif');">
                                        @csrf
                                        @method('DELETE')
                                        <button class="rounded-lg border border-rose-200 bg-rose-50 px-3 py-1.5 text-xs font-semibold text-rose-700 hover:bg-rose-100">Hilangkan</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-4 py-10 text-center text-slate-500">Belum ada parameter divisi PIC. Tambahkan divisi terlebih dahulu sebelum membuat user PIC.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-admin-layout>
