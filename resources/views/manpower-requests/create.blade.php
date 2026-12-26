<x-admin-layout title="Buat Manpower Request">
    <div class="max-w-3xl">
        <div class="mb-4"><a href="{{ route('manpower-requests.index') }}" class="text-sm text-amber-700 hover:text-amber-800">&larr; Kembali</a></div>
        <div class="rounded-xl border border-slate-200 bg-white p-5 sm:p-6">
            <p class="text-sm text-slate-600 mb-4">Input kebutuhan tenaga dari HRD (biasanya diterima 18:00–20:00 untuk kebutuhan besok).</p>
            <form method="POST" action="{{ route('manpower-requests.store') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Lokasi <span class="text-red-500">*</span></label>
                    <select name="location_id" required class="w-full rounded-lg border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500">
                        @foreach ($locations as $location)
                            <option value="{{ $location->id }}" @selected(old('location_id', $requestModel->location_id) == $location->id)>{{ $location->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Tanggal Request Diterima <span class="text-red-500">*</span></label>
                        <input type="date" id="request_date" name="request_date" value="{{ old('request_date', optional(\Illuminate\Support\Carbon::parse($requestModel->request_date))->format('Y-m-d')) }}" required class="w-full rounded-lg border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Tanggal Kerja (Kebutuhan) <span class="text-red-500">*</span></label>
                        <input type="date" id="work_date" name="work_date" value="{{ old('work_date', optional(\Illuminate\Support\Carbon::parse($requestModel->work_date))->format('Y-m-d')) }}" required class="w-full rounded-lg border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500">
                        <p class="mt-1 text-[11px] text-slate-500">Tanggal kerja tidak boleh sebelum tanggal request diterima.</p>
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Diminta Oleh (HRD)</label>
                    <input type="text" name="requested_by_name" value="{{ old('requested_by_name', $requestModel->requested_by_name) }}" class="w-full rounded-lg border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500" placeholder="Nama PIC HRD">
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Catatan</label>
                    <textarea name="notes" rows="3" class="w-full rounded-lg border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500" placeholder="Catatan umum request">{{ old('notes', $requestModel->notes) }}</textarea>
                </div>
                <div class="flex gap-3 pt-2">
                    <button class="rounded-lg bg-amber-600 px-4 py-2 text-sm font-semibold text-white hover:bg-amber-700">Simpan & Lanjut Tambah Item</button>
                    <a href="{{ route('manpower-requests.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700">Batal</a>
                </div>
            </form>
        </div>
    </div>
    <script>
        (function () {
            const req = document.getElementById('request_date');
            const work = document.getElementById('work_date');
            if (!req || !work) return;
            const sync = () => { work.min = req.value || ''; };
            req.addEventListener('change', sync);
            sync();
        })();
    </script>
</x-admin-layout>