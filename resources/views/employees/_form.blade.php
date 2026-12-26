<div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
    <div>
        <label class="block text-sm font-medium text-slate-700 mb-1">Kode Pekerja</label>
        <input type="text" name="employee_code" value="{{ old('employee_code', $employee->employee_code) }}"
            class="w-full rounded-lg border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500" placeholder="Otomatis (JDA-0001) jika kosong">
        <p class="mt-1 text-xs text-slate-500">Boleh dikosongkan, sistem akan generate otomatis.</p>
    </div>
    <div>
        <label class="block text-sm font-medium text-slate-700 mb-1">Status <span class="text-red-500">*</span></label>
        <select name="status" required class="w-full rounded-lg border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500">
            @foreach (['active' => 'Aktif', 'inactive' => 'Nonaktif', 'blacklisted' => 'Blacklist'] as $value => $label)
                <option value="{{ $value }}" @selected(old('status', $employee->status) === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div class="sm:col-span-2">
        <label class="block text-sm font-medium text-slate-700 mb-1">Nama Lengkap <span class="text-red-500">*</span></label>
        <input type="text" name="full_name" value="{{ old('full_name', $employee->full_name) }}" required
            class="w-full rounded-lg border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500" placeholder="Nama pekerja">
    </div>
    <div>
        <label class="block text-sm font-medium text-slate-700 mb-1">No. HP</label>
        <input type="text" name="phone" value="{{ old('phone', $employee->phone) }}"
            class="w-full rounded-lg border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500" placeholder="08xxxxxxxxxx">
    </div>
    <div>
        <label class="block text-sm font-medium text-slate-700 mb-1">Bank</label>
        <input type="text" name="bank_name" value="{{ old('bank_name', $employee->bank_name) }}"
            class="w-full rounded-lg border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500" placeholder="BCA / Mandiri / dll">
    </div>
    <div>
        <label class="block text-sm font-medium text-slate-700 mb-1">No. Rekening</label>
        <input type="text" name="bank_account_no" value="{{ old('bank_account_no', $employee->bank_account_no) }}"
            class="w-full rounded-lg border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500">
    </div>
    <div>
        <label class="block text-sm font-medium text-slate-700 mb-1">Nama Pemilik Rekening</label>
        <input type="text" name="bank_account_name" value="{{ old('bank_account_name', $employee->bank_account_name) }}"
            class="w-full rounded-lg border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500">
    </div>
    <div class="sm:col-span-2">
        <label class="block text-sm font-medium text-slate-700 mb-1">Catatan</label>
        <textarea name="notes" rows="3" class="w-full rounded-lg border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500" placeholder="Catatan opsional">{{ old('notes', $employee->notes) }}</textarea>
    </div>
</div>
