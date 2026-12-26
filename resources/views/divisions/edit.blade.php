<x-admin-layout title="Edit Divisi">
    <div class="max-w-2xl">
        <div class="mb-4"><a href="{{ route('divisions.index') }}" class="text-sm text-amber-700 hover:text-amber-800">&larr; Kembali</a></div>
        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <form method="POST" action="{{ route('divisions.update', $division) }}" class="space-y-4">
                @csrf
                @method('PUT')
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Lokasi</label>
                    <select name="location_id" class="w-full rounded-lg border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500">
                        @foreach ($locations as $location)
                            <option value="{{ $location->id }}" @selected(old('location_id', $division->location_id) == $location->id)>{{ $location->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Nama Divisi <span class="text-red-500">*</span></label>
                    <input type="text" name="name" value="{{ old('name', $division->name) }}" required class="w-full rounded-lg border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500">
                </div>
                <label class="flex items-center gap-2 text-sm text-slate-700">
                    <input type="checkbox" name="is_active" value="1" class="rounded border-slate-300 text-amber-600 focus:ring-amber-500" @checked(old('is_active', $division->is_active))>
                    Aktif
                </label>
                <div class="flex gap-3 pt-2">
                    <button class="rounded-lg bg-amber-600 px-4 py-2 text-sm font-semibold text-white hover:bg-amber-700">Update</button>
                    <a href="{{ route('divisions.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700">Batal</a>
                </div>
            </form>
        </div>
    </div>
</x-admin-layout>