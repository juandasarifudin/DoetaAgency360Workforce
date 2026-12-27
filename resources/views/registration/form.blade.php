<x-app-layout title="Formulir Registrasi Pekerja">
    <div class="min-h-screen bg-slate-100 px-4 py-8">
        <div class="mx-auto max-w-3xl space-y-4">
            <div class="rounded-xl border border-slate-200 bg-white p-5">
                <p class="text-sm font-semibold text-amber-600">Juanda Doeta Agency</p>
                <h1 class="text-xl font-bold text-slate-900 mt-1">Formulir Registrasi Pekerja</h1>
                <p class="text-sm text-slate-600 mt-1">Lengkapi seluruh data wajib. Status registrasi akan <strong>Pending</strong> hingga diverifikasi Admin. Setelah disetujui, <strong>ID Login (JDA-XXXX)</strong> akan dikirim ke email Anda dan digunakan untuk masuk (bukan email).</p>
            </div>

            @if ($errors->any())
                <div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                    <ul class="list-disc pl-5 space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('register.store') }}" enctype="multipart/form-data" class="space-y-4">
                @csrf
                @include('registration._form_fields', ['requireKtp' => true])
                <div class="flex items-center justify-between gap-3">
                    <a href="{{ route('register.token') }}" class="text-sm text-slate-600 hover:text-slate-900">&larr; Kembali ke token</a>
                    <button type="submit" class="rounded-lg bg-amber-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-amber-700">Kirim Registrasi</button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
