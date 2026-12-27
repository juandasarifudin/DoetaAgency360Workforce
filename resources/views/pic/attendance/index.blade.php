@php
    $canOperatePic = in_array(auth()->user()?->role?->value, ['super_admin', 'pic', 'recruitment'], true);
@endphp
<x-admin-layout title="Mode Absensi PIC">
    <div class="space-y-4">
        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <h2 class="font-semibold text-slate-900">QR Absensi Dinamis (PIC)</h2>
            <p class="text-sm text-slate-600 mt-1">Tampilkan QR ini ke pekerja. QR berubah otomatis (token short-lived) untuk mencegah share link lama. Tahap 6: check-in/out menggunakan GPS saat aksi (bukan tracking kontinu).</p>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
            <div class="rounded-xl border border-slate-200 bg-white p-5">
                <form method="GET" class="grid grid-cols-1 sm:grid-cols-2 gap-3 mb-4">
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Lokasi</label>
                        <select name="location_id" class="w-full rounded-lg border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500">
                            <option value="">Pilih lokasi</option>
                            @foreach ($locations as $loc)
                                <option value="{{ $loc->id }}" @selected((string)$locationId === (string)$loc->id)>{{ $loc->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Divisi (opsional)</label>
                        <select name="division_id" class="w-full rounded-lg border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500">
                            <option value="">Semua divisi</option>
                            @foreach ($divisions as $div)
                                <option value="{{ $div->id }}" @selected((string)$divisionId === (string)$div->id)>{{ $div->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Tanggal Kerja</label>
                        <input type="date" name="work_date" value="{{ $workDate }}" class="w-full rounded-lg border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500">
                    </div>
                    <div class="flex items-end gap-2">
                        <button class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white">Terapkan</button>
                    </div>
                </form>

                <div class="border border-slate-200 rounded-xl p-4">
                    <div class="flex items-center justify-between gap-3 mb-3">
                        <div>
                            <p class="text-sm font-semibold text-slate-900">QR Check-in Aktif</p>
                            <p id="qrMeta" class="text-xs text-slate-500 mt-0.5">QR akan muncul setelah generate.</p>
                        </div>
                        @if ($canOperatePic)
                            <button id="btnGenerateQr" type="button" class="rounded-lg bg-amber-600 px-3 py-2 text-sm font-semibold text-white hover:bg-amber-700" {{ !$locationId ? 'disabled' : '' }}>
                                Generate / Refresh QR
                            </button>
                        @endif
                    </div>

                    @if (!$canOperatePic)
                        <div class="rounded-lg bg-slate-50 border border-slate-200 px-3 py-2 text-xs text-slate-600">Mode baca saja (kroscek HRD / Agency). Generate QR dan checkout hanya dilakukan PIC.</div>
                    @elseif (!$locationId)
                        <div class="rounded-lg bg-amber-50 border border-amber-200 px-3 py-2 text-sm text-amber-800">Pilih lokasi dulu, lalu klik Generate.</div>
                    @endif

                    <div class="flex flex-col items-center gap-3 py-2">
                        <div id="qrBox" class="bg-white p-3 rounded-lg border border-slate-200"></div>
                        <div class="w-full">
                            <label class="block text-[11px] font-medium text-slate-500 mb-1">Link check-in (fallback)</label>
                            <input id="qrUrl" type="text" readonly class="w-full rounded-lg border-slate-300 text-xs bg-slate-50" value="{{ $checkinUrl ?? '' }}" placeholder="Belum ada QR aktif">
                        </div>
                        <p class="text-[11px] text-slate-500 text-center">Pekerja scan QR → login worker → konfirmasi check-in. Token refresh otomatis tiap 60 detik.</p>
                    </div>
                </div>
            </div>

            <div class="rounded-xl border border-slate-200 bg-white p-5">
                <div class="flex items-center justify-between gap-3 mb-3">
                    <h3 class="font-semibold text-slate-900">Daftar Assignment (Tanggal Ini)</h3>
                    <span class="text-xs text-slate-500">PIC bisa checkout manual (GPS saat klik)</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50">
                            <tr>
                                <th class="px-3 py-2 text-left font-semibold text-slate-600">Jam</th>
                                <th class="px-3 py-2 text-left font-semibold text-slate-600">Divisi</th>
                                <th class="px-3 py-2 text-left font-semibold text-slate-600">Pekerja</th>
                                <th class="px-3 py-2 text-left font-semibold text-slate-600">Status</th>
                                <th class="px-3 py-2 text-right font-semibold text-slate-600">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($assignments as $a)
                                @php $att = $a->attendance; @endphp
                                <tr>
                                    <td class="px-3 py-2 text-slate-700 whitespace-nowrap">{{ \Illuminate\Support\Str::of($a->start_time)->substr(0,5) }}</td>
                                    <td class="px-3 py-2 text-slate-700">{{ $a->slot?->division?->name ?? '-' }}</td>
                                    <td class="px-3 py-2 text-slate-700">
                                        {{ $a->employee?->full_name ?? '-' }}
                                        <div class="text-[11px] text-slate-400">{{ $a->employee?->employee_code }}</div>
                                    </td>
                                    <td class="px-3 py-2">
                                        @if ($att?->check_out_at)
                                            <span class="inline-flex rounded-full border px-2.5 py-1 text-xs font-medium bg-slate-100 text-slate-700 border-slate-200">Out {{ $att->check_out_at->format('H:i') }}</span>
                                        @elseif ($att?->check_in_at)
                                            <span class="inline-flex rounded-full border px-2.5 py-1 text-xs font-medium bg-emerald-50 text-emerald-700 border-emerald-200">In {{ $att->check_in_at->format('H:i') }}</span>
                                        @else
                                            <span class="inline-flex rounded-full border px-2.5 py-1 text-xs font-medium bg-amber-50 text-amber-700 border-amber-200">{{ ucfirst($a->status) }}</span>
                                        @endif
                                        @if($att?->check_in_distance_m !== null)
                                            <div class="text-[10px] text-slate-400 mt-1">GPS in: {{ $att->check_in_distance_m }}m</div>
                                        @endif
                                    </td>
                                    <td class="px-3 py-2 text-right">
                                        @if ($canOperatePic && $att?->check_in_at && ! $att?->check_out_at)
                                            <form method="POST" action="{{ route('pic.attendance.checkout', $a) }}" class="gps-checkout-form inline">
                                                @csrf
                                                <input type="hidden" name="lat" value="">
                                                <input type="hidden" name="lng" value="">
                                                <input type="hidden" name="accuracy_m" value="">
                                                <button type="submit" class="rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs font-medium text-slate-700 hover:bg-slate-50">Checkout</button>
                                            </form>
                                        @else
                                            <span class="text-xs text-slate-400">-</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="px-3 py-8 text-center text-slate-500">Belum ada assignment untuk filter ini.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
    @if ($canOperatePic)
    <script>
        (function () {
            const btn = document.getElementById('btnGenerateQr');
            const box = document.getElementById('qrBox');
            const urlInput = document.getElementById('qrUrl');
            const meta = document.getElementById('qrMeta');
            let timer = null;

            async function generate() {
                const locationId = new URLSearchParams(window.location.search).get('location_id') || document.querySelector('[name="location_id"]')?.value;
                const divisionId = new URLSearchParams(window.location.search).get('division_id') || document.querySelector('[name="division_id"]')?.value || '';
                const workDate = new URLSearchParams(window.location.search).get('work_date') || document.querySelector('[name="work_date"]')?.value;
                if (!locationId) { meta.textContent = 'Pilih lokasi dulu.'; return; }

                btn.disabled = true;
                meta.textContent = 'Membuat QR...';
                try {
                    const res = await fetch(@json(route('pic.attendance.token')), {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': @json(csrf_token()),
                        },
                        body: JSON.stringify({ location_id: locationId, division_id: divisionId || null, work_date: workDate })
                    });
                    const data = await res.json();
                    if (!res.ok) throw new Error(data.message || 'Gagal membuat token');
                    urlInput.value = data.url;
                    box.innerHTML = '';
                    new QRCode(box, { text: data.url, width: 220, height: 220, correctLevel: QRCode.CorrectLevel.M });
                    const exp = new Date(data.expires_at);
                    meta.textContent = 'Token aktif. Expired: ' + exp.toLocaleTimeString() + ' (auto refresh 60s)';
                } catch (e) {
                    meta.textContent = e.message || 'Gagal generate QR';
                } finally {
                    btn.disabled = false;
                }
            }

            if (btn) {
                btn.addEventListener('click', async () => {
                    await generate();
                    if (timer) clearInterval(timer);
                    timer = setInterval(generate, 60000);
                });
            }

            const hasLocation = !!(new URLSearchParams(window.location.search).get('location_id'));
            if (hasLocation && btn) {
                generate();
                timer = setInterval(generate, 60000);
            }

            // GPS capture for PIC checkout buttons
            function setStatus(btn, text, disabled) { btn.textContent = text; btn.disabled = disabled; btn.classList.toggle('opacity-60', !!disabled); }
            document.querySelectorAll('.gps-checkout-form').forEach(function (form) {
                form.addEventListener('submit', function (e) {
                    const latInput = form.querySelector('input[name="lat"]');
                    const lngInput = form.querySelector('input[name="lng"]');
                    const accInput = form.querySelector('input[name="accuracy_m"]');
                    const b = form.querySelector('button[type="submit"]');
                    if (latInput.value && lngInput.value) return;
                    e.preventDefault();
                    if (!navigator.geolocation) { alert('Browser tidak mendukung GPS.'); return; }
                    const original = b.textContent;
                    setStatus(b, 'Ambil GPS...', true);
                    navigator.geolocation.getCurrentPosition(function (pos) {
                        latInput.value = pos.coords.latitude;
                        lngInput.value = pos.coords.longitude;
                        accInput.value = Math.round(pos.coords.accuracy || 0);
                        setStatus(b, 'Simpan...', true);
                        form.submit();
                    }, function (err) {
                        setStatus(b, original, false);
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
    @endif
</x-admin-layout>