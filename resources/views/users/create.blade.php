<x-admin-layout title="Tambah User Internal">
    <div class="max-w-xl space-y-4">
        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <h1 class="text-lg font-semibold text-slate-900">Tambah User Internal</h1>
                    <p class="text-sm text-slate-600 mt-1">ID Login otomatis dibuat berdasarkan role (mis. ADM-0001, HRD-0001, PIC-0001). ID Login &amp; password sementara dikirim ke email, dan password ditampilkan sekali di layar. User wajib menggantinya saat login pertama.</p>
                </div>
                <a href="{{ route('users.index') }}" class="text-sm text-amber-700 hover:text-amber-800 whitespace-nowrap">&larr; Daftar User</a>
            </div>
        </div>

        <form method="POST" action="{{ route('users.store') }}" class="rounded-xl border border-slate-200 bg-white p-5 space-y-4" id="create-user-form">
            @csrf
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Nama Lengkap <span class="text-red-500">*</span></label>
                <input type="text" name="name" value="{{ old('name') }}" required minlength="2" maxlength="120"
                    class="w-full rounded-lg border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Role <span class="text-red-500">*</span></label>
                <select name="role" id="role-select" required class="w-full rounded-lg border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500">
                    <option value="">- Pilih Role -</option>
                    @foreach ($roles as $roleOption)
                        <option value="{{ $roleOption->value }}" @selected(old('role') === $roleOption->value)>{{ $roleOption->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Email <span class="text-red-500">*</span></label>
                <input type="email" name="email" value="{{ old('email') }}" required maxlength="150"
                    class="w-full rounded-lg border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500">
                <p class="mt-1 text-xs text-slate-500">ID Login &amp; password sementara akan dikirim ke email ini.</p>
            </div>
            <div id="pic-division-field" class="{{ old('role') === 'pic' ? '' : 'hidden' }}">
                <label class="block text-sm font-medium text-slate-700 mb-1">Nama Divisi (khusus PIC) <span class="text-red-500">*</span></label>
                <select name="pic_division_id" id="pic-division-select" class="w-full rounded-lg border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500">
                    <option value="">- Pilih Divisi -</option>
                    @foreach ($picDivisions as $division)
                        <option value="{{ $division->id }}" @selected((string) old('pic_division_id') === (string) $division->id)>{{ $division->name }}</option>
                    @endforeach
                </select>
                <p class="mt-1 text-xs text-slate-500">Divisi dikelola di menu <a href="{{ route('pic-divisions.index') }}" class="text-amber-700 hover:underline">Parameter Divisi PIC</a>.</p>
            </div>

            <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                <a href="{{ route('users.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Batal</a>
                <button type="submit" class="rounded-lg bg-amber-600 px-5 py-2 text-sm font-semibold text-white hover:bg-amber-700">Buat User &amp; Kirim Password</button>
            </div>
        </form>
    </div>
    <script>
        (function () {
            const role = document.getElementById('role-select');
            const field = document.getElementById('pic-division-field');
            const select = document.getElementById('pic-division-select');
            function toggle() {
                const isPic = role.value === 'pic';
                field.classList.toggle('hidden', !isPic);
                select.required = isPic;
                if (!isPic) select.value = '';
            }
            role.addEventListener('change', toggle);
            toggle();
        })();
    </script>
</x-admin-layout>
