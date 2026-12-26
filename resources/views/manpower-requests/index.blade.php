<x-admin-layout title="Manpower Request">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-4">
        <div>
            <p class="text-sm text-slate-600">Request kebutuhan tenaga dari HRD (Borobudur). Buat request, tambah item, lalu generate slot.</p>
        </div>
        <a href="{{ route('manpower-requests.create') }}" class="inline-flex items-center justify-center rounded-lg bg-amber-600 px-4 py-2 text-sm font-semibold text-white hover:bg-amber-700">+ Buat Request</a>
    </div>

    <div class="rounded-xl border border-slate-200 bg-white p-4 mb-4">
        <form method="GET" class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Tanggal Kerja</label>
                <input type="date" name="work_date" value="{{ $workDate }}" class="w-full rounded-lg border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Status</label>
                <select name="status" class="w-full rounded-lg border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500">
                    <option value="">Semua</option>
                    @foreach (['draft'=>'Draft','published'=>'Published','closed'=>'Closed','cancelled'=>'Cancelled'] as $v=>$l)
                        <option value="{{ $v }}" @selected($status===$v)>{{ $l }}</option>
                    @endforeach
                </select>
            </div>
            <div class="flex items-end gap-2">
                <button class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white">Filter</button>
                <a href="{{ route('manpower-requests.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700">Reset</a>
            </div>
        </form>
    </div>

    <div class="rounded-xl border border-slate-200 bg-white overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="px-4 py-3 text-left font-semibold text-slate-600">Tgl Kerja</th>
                        <th class="px-4 py-3 text-left font-semibold text-slate-600">Lokasi</th>
                        <th class="px-4 py-3 text-left font-semibold text-slate-600">Diminta Oleh</th>
                        <th class="px-4 py-3 text-left font-semibold text-slate-600">Item</th>
                        <th class="px-4 py-3 text-left font-semibold text-slate-600">Status</th>
                        <th class="px-4 py-3 text-right font-semibold text-slate-600">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($requests as $req)
                        <tr>
                            <td class="px-4 py-3 font-medium text-slate-900">{{ $req->work_date?->format('d M Y') }}</td>
                            <td class="px-4 py-3 text-slate-700">{{ $req->location?->name }}</td>
                            <td class="px-4 py-3 text-slate-700">{{ $req->requested_by_name ?: '-' }}</td>
                            <td class="px-4 py-3 text-slate-700">{{ $req->items_count }}</td>
                            <td class="px-4 py-3">
                                <span class="inline-flex rounded-full border px-2.5 py-1 text-xs font-medium {{ $req->status === 'published' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : ($req->status === 'draft' ? 'bg-amber-50 text-amber-700 border-amber-200' : 'bg-slate-100 text-slate-700 border-slate-200') }}">
                                    {{ ucfirst($req->status) }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right">
                                <div class="inline-flex items-center gap-3">
                                    <a href="{{ route('manpower-requests.show', $req) }}" class="text-amber-700 hover:text-amber-800 font-medium">Detail</a>
                                    @if ($req->status === 'draft')
                                        <form method="POST" action="{{ route('manpower-requests.destroy', $req) }}" class="inline" onsubmit="return confirm('Hapus request draft ini? Data item di dalamnya juga akan dihapus.');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-red-600 hover:text-red-700 font-medium">Hapus</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-10 text-center text-slate-500">Belum ada manpower request.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($requests->hasPages())
            <div class="px-4 py-3 border-t border-slate-200">{{ $requests->links() }}</div>
        @endif
    </div>
</x-admin-layout>