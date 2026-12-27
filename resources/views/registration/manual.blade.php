<x-admin-layout title="Tambah Pekerja Manual">
    <div class="max-w-3xl space-y-4">
        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <div class="flex items-center justify-between gap-3">
                <div>
                    <h1 class="text-lg font-semibold text-slate-900">Tambah Pekerja Manual</h1>
                    <p class="text-sm text-slate-600 mt-1">Pendaftaran oleh Admin. ID Login / Kode Pekerja dibuat otomatis, status langsung <strong>Approved</strong>, dan ID Login dikirim ke email pekerja untuk dipakai login (bukan email).</p>
                </div>
                <a href="{{ route('registration.verifications.index') }}" class="text-sm text-amber-700 hover:text-amber-800">&larr; Verifikasi Registrasi</a>
            </div>
        </div>

        <form method="POST" action="{{ route('registration.manual.store') }}" class="space-y-4">
            @csrf
            @include('registration._form_fields', ['requireKtp' => false])
            <div class="flex justify-end gap-2">
                <a href="{{ route('registration.verifications.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Batal</a>
                <button type="submit" class="rounded-lg bg-amber-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-amber-700">Simpan &amp; Setujui Pekerja</button>
            </div>
        </form>
    </div>
</x-admin-layout>
