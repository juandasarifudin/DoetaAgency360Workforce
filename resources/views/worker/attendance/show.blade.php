<x-admin-layout title="Absensi (GPS)">
    <div class="max-w-2xl space-y-4">
        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <h2 class="font-semibold text-slate-900">Check-in / Checkout (QR + GPS)</h2>
            <p class="text-sm text-slate-600 mt-1">Scan QR dari PIC untuk check-in. GPS diambil saat Anda menekan tombol check-in/checkout (bukan tracking terus-menerus). Izin lokasi browser wajib aktif.</p>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <form method="GET" action="{{ route('worker.attendance.show') }}" class="flex gap-2 items-end">
                <div class="flex-1">
                    <label class="block text-xs font-medium text-slate-600 mb-1">Token / Kode QR</label>
                    <input type="text" name="token" value="{{ $tokenPlain }}" class="w-full rounded-lg border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500" placeholder="Tempel token dari QR/link">
                </div>
                <button class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white">Cek Token</button>
            </form>
            @if ($tokenError)
                <div class="mt-3 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">{{ $tokenError }}</div>
            @endif
            @if ($token)
                <div class="mt-3 rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2 text-sm text-emerald-800">
                    Token valid untuk <span class="font-medium">{{ $token->location?->name ?? 'Lokasi' }}</span>
                    @if($token->division) / <span class="font-medium">{{ $token->division->name }}</span>@endif
                    · tanggal {{ $token->work_date?->format('d M Y') }} · berlaku sampai {{ $token->expires_at?->format('H:i:s') }}.
                </div>
            @endif
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <h3 class="font-semibold text-slate-900 mb-3">Jadwal Saya untuk Token Ini (Check-in)</h3>
            @if (!$tokenPlain)
                <p class="text-sm text-slate-500">Scan QR PIC untuk mengisi token otomatis.</p>
            @elseif (!$token)
                <p class="text-sm text-slate-500">Token tidak valid/expired.</p>
            @elseif ($assignments->isEmpty())
                <p class="text-sm text-slate-500">Tidak ada jadwal aktif Anda yang cocok dengan lokasi/divisi/tanggal token ini.</p>
            @else
                <div class="space-y-3">
                    @foreach ($assignments as $a)
                        @php $att = $a->attendance; @endphp
                        <div class="border border-slate-200 rounded-lg p-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                            <div>
                                <div class="font-medium text-slate-900">{{ $a->slot?->division?->name ?? '-' }} · {{ \Illuminate\Support\Str::of($a->start_time)->substr(0,5) }}</div>
                                <div class="text-xs text-slate-500 mt-0.5">{{ $a->slot?->location?->name ?? '-' }} · {{ $a->work_date?->format('d M Y') }}</div>
                                <div class="mt-1">
                                    @if ($att?->check_in_at)
                                        <span class="inline-flex rounded-full border px-2.5 py-1 text-xs font-medium bg-emerald-50 text-emerald-700 border-emerald-200">Sudah check-in {{ $att->check_in_at->format('H:i') }}</span>
                                    @else
                                        <span class="inline-flex rounded-full border px-2.5 py-1 text-xs font-medium bg-amber-50 text-amber-700 border-amber-200">{{ ucfirst($a->status) }}</span>
                                    @endif
                                </div>
                            </div>
                            <div>
                                @if (!$att?->check_in_at)
                                    <form method="POST" action="{{ route('worker.attendance.checkin') }}" class="gps-att-form">
                                        @csrf
                                        <input type="hidden" name="token" value="{{ $tokenPlain }}">
                                        <input type="hidden" name="shift_assignment_id" value="{{ $a->id }}">
                                        <input type="hidden" name="lat" value="">
                                        <input type="hidden" name="lng" value="">
                                        <input type="hidden" name="accuracy_m" value="">
                                        <button type="submit" class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700">Check-in (GPS)</button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <h3 class="font-semibold text-slate-900 mb-1">Checkout</h3>
            <p class="text-xs text-slate-500 mb-3">Checkout mencatat jam selesai aktual. GPS diambil saat tombol ditekan.</p>
            @if ($checkoutAssignments->isEmpty())
                <p class="text-sm text-slate-500">Tidak ada jadwal yang sedang check-in.</p>
            @else
                <div class="space-y-3">
                    @foreach ($checkoutAssignments as $a)
                        @php $att = $a->attendance; @endphp
                        <div class="border border-slate-200 rounded-lg p-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                            <div>
                                <div class="font-medium text-slate-900">{{ $a->slot?->division?->name ?? '-' }} · {{ \Illuminate\Support\Str::of($a->start_time)->substr(0,5) }}</div>
                                <div class="text-xs text-slate-500 mt-0.5">{{ $a->slot?->location?->name ?? '-' }} · {{ $a->work_date?->format('d M Y') }}</div>
                                <div class="mt-1 text-xs text-slate-600">Check-in: {{ $att?->check_in_at?->format('d M Y H:i') ?? '-' }}</div>
                            </div>
                            <div>
                                <form method="POST" action="{{ route('worker.attendance.checkout') }}" class="gps-att-form">
                                    @csrf
                                    <input type="hidden" name="shift_assignment_id" value="{{ $a->id }}">
                                    <input type="hidden" name="lat" value="">
                                    <input type="hidden" name="lng" value="">
                                    <input type="hidden" name="accuracy_m" value="">
                                    <button type="submit" class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-800">Checkout (GPS)</button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <p class="text-xs text-slate-500">Catatan: GPS hanya diambil saat check-in/checkout (tanpa tracking kontinu). Selfie belum aktif.</p>
    </div>

    <script>
        (function () {
            function setStatus(btn, text, disabled) {
                btn.textContent = text;
                btn.disabled = disabled;
                btn.classList.toggle('opacity-60', !!disabled);
            }

            document.querySelectorAll('.gps-att-form').forEach(function (form) {
                form.addEventListener('submit', function (e) {
                    const latInput = form.querySelector('input[name="lat"]');
                    const lngInput = form.querySelector('input[name="lng"]');
                    const accInput = form.querySelector('input[name="accuracy_m"]');
                    const btn = form.querySelector('button[type="submit"]');

                    // if already filled (retry after capture), allow normal submit
                    if (latInput.value && lngInput.value) return;

                    e.preventDefault();
                    if (!navigator.geolocation) {
                        alert('Browser tidak mendukung GPS. Gunakan browser/perangkat lain.');
                        return;
                    }

                    const original = btn.textContent;
                    setStatus(btn, 'Mengambil GPS...', true);

                    navigator.geolocation.getCurrentPosition(function (pos) {
                        latInput.value = pos.coords.latitude;
                        lngInput.value = pos.coords.longitude;
                        accInput.value = Math.round(pos.coords.accuracy || 0);
                        setStatus(btn, 'Menyimpan...', true);
                        form.submit();
                    }, function (err) {
                        setStatus(btn, original, false);
                        let msg = 'Gagal mengambil lokasi GPS.';
                        if (err && err.code === 1) msg = 'Izin lokasi ditolak. Aktifkan izin lokasi browser lalu coba lagi.';
                        if (err && err.code === 2) msg = 'Lokasi tidak tersedia. Pastikan GPS aktif.';
                        if (err && err.code === 3) msg = 'Pengambilan lokasi timeout. Coba lagi.';
                        alert(msg);
                    }, { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 });
                });
            });
        })();
    </script>
</x-admin-layout>