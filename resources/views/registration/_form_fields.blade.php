@php($requireKtp = $requireKtp ?? false)

<div class="space-y-6">
    <div class="rounded-xl border border-slate-200 bg-white p-5 space-y-4">
        <h2 class="font-semibold text-slate-900">Data Diri Sesuai KTP</h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div class="sm:col-span-2">
                <label class="block text-sm font-medium text-slate-700 mb-1">Nama Lengkap Sesuai KTP <span class="text-red-500">*</span></label>
                <input type="text" name="full_name" value="{{ old('full_name') }}" required maxlength="120"
                    class="w-full rounded-lg border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500">
            </div>
            <div class="sm:col-span-2">
                <label class="block text-sm font-medium text-slate-700 mb-1">Alamat Sesuai KTP <span class="text-red-500">*</span></label>
                <textarea name="address_ktp" rows="3" required maxlength="2000"
                    class="w-full rounded-lg border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500">{{ old('address_ktp') }}</textarea>
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Pendidikan Terakhir <span class="text-red-500">*</span></label>
                <input type="text" name="education" list="education-options" value="{{ old('education') }}" required maxlength="100"
                    class="w-full rounded-lg border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500" placeholder="Contoh: SMA/SMK, D3, S1">
                <datalist id="education-options">
                    <option value="SMA / SMK"><option value="D1"><option value="D2"><option value="D3"><option value="S1"><option value="S2"><option value="Lainnya">
                </datalist>
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Tanggal Pertama Bekerja <span class="text-slate-400">(opsional)</span></label>
                <input type="date" name="first_work_date" value="{{ old('first_work_date') }}"
                    class="w-full rounded-lg border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500">
            </div>
        </div>
    </div>

    <div class="rounded-xl border border-slate-200 bg-white p-5 space-y-4">
        <h2 class="font-semibold text-slate-900">Informasi Bank &amp; Rekening</h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Nama Bank <span class="text-red-500">*</span></label>
                <input type="text" name="bank_name" value="{{ old('bank_name') }}" required maxlength="80"
                    class="w-full rounded-lg border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500" placeholder="Contoh: BCA, Mandiri, BNI">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Nomor Rekening <span class="text-red-500">*</span></label>
                <input type="text" name="bank_account_no" value="{{ old('bank_account_no') }}" required minlength="5" maxlength="50"
                    class="w-full rounded-lg border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500">
            </div>
            <div class="sm:col-span-2">
                <label class="block text-sm font-medium text-slate-700 mb-1">Nama Pemilik Rekening <span class="text-red-500">*</span></label>
                <input type="text" name="bank_account_name" value="{{ old('bank_account_name') }}" required maxlength="120"
                    class="w-full rounded-lg border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500">
            </div>
        </div>
        <div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
            Informasi: Rekening bank selain BCA akan dikenakan biaya administrasi transfer sebesar Rp2.500 per transaksi gajian. Biaya tersebut dipotong dari THP pekerja.
        </div>
    </div>

    <div class="rounded-xl border border-slate-200 bg-white p-5 space-y-4">
        <h2 class="font-semibold text-slate-900">Kontak &amp; Kontak Darurat</h2>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Nomor WhatsApp <span class="text-red-500">*</span></label>
                <input type="text" name="whatsapp" value="{{ old('whatsapp') }}" required minlength="8" maxlength="30"
                    class="w-full rounded-lg border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Email <span class="text-red-500">*</span></label>
                <input type="email" name="email" value="{{ old('email') }}" required maxlength="150"
                    class="w-full rounded-lg border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Nama Kontak Darurat <span class="text-red-500">*</span></label>
                <input type="text" name="emergency_contact_name" value="{{ old('emergency_contact_name') }}" required maxlength="120"
                    class="w-full rounded-lg border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Nomor Telepon Kontak Darurat <span class="text-red-500">*</span></label>
                <input type="text" name="emergency_contact_phone" value="{{ old('emergency_contact_phone') }}" required minlength="8" maxlength="30"
                    class="w-full rounded-lg border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500">
            </div>
        </div>
    </div>

    @if ($requireKtp)
        <div class="rounded-xl border border-slate-200 bg-white p-5 space-y-3">
            <h2 class="font-semibold text-slate-900">Verifikasi KTP</h2>
            <p class="text-xs text-slate-600">Foto KTP hanya digunakan untuk verifikasi awal oleh Admin dan akan dihapus permanen setelah disetujui atau ditolak. File disimpan secara privat tanpa URL publik.</p>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Upload KTP <span class="text-red-500">*</span></label>
                <input type="file" name="ktp" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" required
                    class="w-full rounded-lg border-slate-300 text-sm text-slate-700 file:mr-3 file:rounded-md file:border-0 file:bg-amber-50 file:px-3 file:py-1.5 file:text-sm file:font-medium file:text-amber-800 focus:border-amber-500 focus:ring-amber-500">
                <p class="mt-1 text-xs text-slate-500">Format JPG/JPEG/PNG/WEBP, maksimal 4 MB.</p>
            </div>
        </div>
    @endif

    <div class="rounded-xl border border-slate-200 bg-white p-5 space-y-4">
        <h2 class="font-semibold text-slate-900">Akun Login Pekerja</h2>
        <p class="text-xs text-slate-600">Akun baru aktif setelah Admin menyetujui registrasi (atau langsung aktif pada pendaftaran manual oleh Admin).</p>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Password <span class="text-red-500">*</span></label>
                <input type="password" name="password" required minlength="8" autocomplete="new-password"
                    class="w-full rounded-lg border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Konfirmasi Password <span class="text-red-500">*</span></label>
                <input type="password" name="password_confirmation" required minlength="8" autocomplete="new-password"
                    class="w-full rounded-lg border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500">
            </div>
        </div>
    </div>
</div>
