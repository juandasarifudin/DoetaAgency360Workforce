<x-admin-layout title="Review Absensi (HRD/PIC)">
    <div class="space-y-4">
        <div class="rounded-xl border border-slate-200 bg-white p-5">
            <div class="flex flex-col lg:flex-row lg:items-start lg:justify-between gap-4">
                <div>
                    <h2 class="font-semibold text-slate-900">Attendance Review - Submit ke Finance</h2>
                    <p class="text-sm text-slate-600 mt-1">HRD/PIC review data check-in/out aktual lintas divisi. Revisi bila perlu (wajib alasan), lalu pilih data yang siap dan <span class="font-medium">Submit to Payroll</span>. Data yang sudah disubmit terkunci dan masuk ke Finance.</p>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
            <div class="rounded-xl border border-slate-200 bg-white p-4"><p class="text-sm text-slate-500">Total</p><p class="mt-1 text-2xl font-bold text-slate-900">{{ $summary['total'] }}</p></div>
            <div class="rounded-xl border border-amber-200 bg-amber-50 p-4"><p class="text-sm text-amber-700">Pending Review</p><p class="mt-1 text-2xl font-bold text-amber-700">{{ $summary['pending_review'] }}</p></div>
            <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4"><p class="text-sm text-emerald-700">Sudah Disubmit</p><p class="mt-1 text-2xl font-bold text-emerald-700">{{ $summary['submitted'] }}</p></div>
            <div class="rounded-xl border border-slate-200 bg-white p-4"><p class="text-sm text-slate-500">Belum Lengkap</p><p class="mt-1 text-2xl font-bold text-slate-700">{{ $summary['incomplete'] }}</p></div>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white p-4">
            <form method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Dari Tanggal</label>
                    <input type="date" name="date_from" value="{{ $dateFrom }}" class="w-full rounded-lg border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Sampai Tanggal</label>
                    <input type="date" name="date_to" value="{{ $dateTo }}" class="w-full rounded-lg border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Divisi</label>
                    <select name="division_id" class="w-full rounded-lg border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500">
                        <option value="">Semua divisi</option>
                        @foreach ($divisions as $div)
                            <option value="{{ $div->id }}" @selected((string)$divisionId === (string)$div->id)>{{ $div->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Nama/Kode Pekerja</label>
                    <input type="text" name="worker" value="{{ $worker }}" placeholder="Cari..." class="w-full rounded-lg border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500">
                </div>
                <div>
                    <label class="block text-xs font-medium text-slate-600 mb-1">Status</label>
                    <select name="status" class="w-full rounded-lg border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500">
                        <option value="">Semua</option>
                        <option value="pending_review" @selected($status==='pending_review')>Pending review (siap submit)</option>
                        <option value="submitted" @selected($status==='submitted')>Sudah disubmit</option>
                        <option value="incomplete" @selected($status==='incomplete')>Belum lengkap</option>
                    </select>
                </div>
                <div class="flex items-end gap-2">
                    <button class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white">Filter</button>
                    <a href="{{ route('attendance-review.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700">Reset</a>
                </div>
            </form>
        </div>

        <form method="POST" action="{{ route('attendance-review.submit') }}" id="submitPayrollForm">
            @csrf
            <input type="hidden" name="date_from" value="{{ $dateFrom }}">
            <input type="hidden" name="date_to" value="{{ $dateTo }}">
            <div class="rounded-xl border border-slate-200 bg-white overflow-hidden">
                <div class="px-4 py-3 border-b border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div class="text-sm text-slate-600">Centang data yang siap, lalu submit ke Finance. Bisa sebagian periode. Jika batch direject Finance, data kembali muncul di sini untuk direvisi.</div>
                    <div class="flex items-center gap-2">
                        <label class="text-sm text-slate-600 inline-flex items-center gap-2"><input type="checkbox" id="checkAll" class="rounded border-slate-300 text-amber-600 focus:ring-amber-500"> Pilih semua (pending)</label>
                        <button type="submit" class="rounded-lg bg-amber-600 px-4 py-2 text-sm font-semibold text-white hover:bg-amber-700" onclick="return confirm('Submit data terpilih ke Finance? Data yang disubmit akan terkunci dan tidak bisa direvisi.');">Submit to Payroll</button>
                    </div>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50">
                            <tr>
                                <th class="px-3 py-3 text-left font-semibold text-slate-600">Pilih</th>
                                <th class="px-3 py-3 text-left font-semibold text-slate-600">Tanggal</th>
                                <th class="px-3 py-3 text-left font-semibold text-slate-600">Pekerja</th>
                                <th class="px-3 py-3 text-left font-semibold text-slate-600">Divisi</th>
                                <th class="px-3 py-3 text-left font-semibold text-slate-600">Check-in</th>
                                <th class="px-3 py-3 text-left font-semibold text-slate-600">Check-out</th>
                                <th class="px-3 py-3 text-left font-semibold text-slate-600">Durasi</th>
                                <th class="px-3 py-3 text-right font-semibold text-slate-600">Nominal (Preview)</th>
                                <th class="px-3 py-3 text-left font-semibold text-slate-600">Status</th>
                                <th class="px-3 py-3 text-right font-semibold text-slate-600">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($attendances as $a)
                                @php
                                    $locked = $a->payroll && $a->payroll->payroll_batch_id;
                                    $complete = $a->check_in_at && $a->check_out_at;
                                    $canSelect = $complete && ! $locked;
                                    $preview = $a->preview;
                                @endphp
                                <tr class="{{ $locked ? 'bg-emerald-50/40' : '' }}">
                                    <td class="px-3 py-3">
                                        @if ($canSelect)
                                            <input type="checkbox" name="attendance_ids[]" value="{{ $a->id }}" class="row-check rounded border-slate-300 text-amber-600 focus:ring-amber-500">
                                        @else
                                            <span class="text-slate-300">—</span>
                                        @endif
                                    </td>
                                    <td class="px-3 py-3 whitespace-nowrap text-slate-700">{{ $a->work_date?->format('d M Y') }}</td>
                                    <td class="px-3 py-3 text-slate-900 font-medium">{{ $a->employee?->full_name ?? '-' }}<div class="text-[11px] text-slate-400">{{ $a->employee?->employee_code }}</div></td>
                                    <td class="px-3 py-3 text-slate-700">{{ $a->slot?->division?->name ?? '-' }}</td>
                                    <td class="px-3 py-3 whitespace-nowrap text-slate-700">{{ $a->check_in_at?->format('H:i') ?? '-' }}</td>
                                    <td class="px-3 py-3 whitespace-nowrap text-slate-700">{{ $a->check_out_at?->format('H:i') ?? '-' }}</td>
                                    <td class="px-3 py-3 whitespace-nowrap text-slate-700">
                                        @if ($preview)
                                            {{ floor($preview['actual_work_minutes']/60) }}j {{ $preview['actual_work_minutes']%60 }}m
                                            <div class="text-[11px] text-slate-400">{{ $preview['is_night_shift'] ? 'Malam' : 'Siang' }}</div>
                                        @else
                                            <span class="text-slate-400">-</span>
                                        @endif
                                    </td>
                                    <td class="px-3 py-3 text-right whitespace-nowrap">
                                        @if ($preview)
                                            <div class="font-medium text-slate-900">Rp {{ number_format($preview['client_total_amount'],0,',','.') }}</div>
                                            <div class="text-[11px] text-slate-400">Base {{ number_format($preview['client_base_amount'],0,',','.') }} + OT {{ number_format($preview['client_ot_amount'],0,',','.') }} + Adm {{ number_format($preview['client_admin_fee'],0,',','.') }}</div>
                                        @else
                                            <span class="text-slate-400">-</span>
                                        @endif
                                    </td>
                                    <td class="px-3 py-3">
                                        @if ($locked)
                                            <span class="inline-flex rounded-full border px-2.5 py-1 text-xs font-medium bg-emerald-50 text-emerald-700 border-emerald-200">Submitted</span>
                                            <div class="text-[10px] text-slate-400 mt-1">{{ $a->payroll?->batch?->batch_code }}</div>
                                        @elseif ($complete)
                                            <span class="inline-flex rounded-full border px-2.5 py-1 text-xs font-medium bg-amber-50 text-amber-700 border-amber-200">Pending review</span>
                                        @else
                                            <span class="inline-flex rounded-full border px-2.5 py-1 text-xs font-medium bg-slate-100 text-slate-600 border-slate-200">Belum lengkap</span>
                                        @endif
                                    </td>
                                    <td class="px-3 py-3 text-right">
                                        @if (! $locked && $complete)
                                            <div class="flex items-center justify-end gap-2">
                                                <button type="button" class="text-amber-700 hover:text-amber-800 font-medium text-xs" onclick="openReviseModal({{ $a->id }}, '{{ $a->check_in_at?->format('Y-m-d\TH:i') }}', '{{ $a->check_out_at?->format('Y-m-d\TH:i') }}', @js($a->employee?->full_name))">Revisi</button>
                                                <form method="POST" action="{{ route('attendance-review.destroy', $a) }}" onsubmit="return confirm('Hapus data attendance ini? Data akan di-soft delete (tidak tampil), tapi riwayat tetap ada di database.');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <input type="hidden" name="reason" value="Dihapus oleh HRD dari halaman review">
                                                    <button type="submit" class="text-rose-600 hover:text-rose-700 font-medium text-xs">Hapus</button>
                                                </form>
                                            </div>
                                        @elseif($locked)
                                            <span class="text-xs text-slate-400">Terkunci</span>
                                        @else
                                            <span class="text-xs text-slate-400">-</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="10" class="px-4 py-10 text-center text-slate-500">Tidak ada data attendance pada filter ini.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($attendances->hasPages())
                    <div class="px-4 py-3 border-t border-slate-200">{{ $attendances->links() }}</div>
                @endif
            </div>
        </form>
    </div>

    {{-- Revise modal --}}
    <div id="reviseModal" class="hidden fixed inset-0 z-50 items-center justify-center bg-slate-900/40 p-4">
        <div class="w-full max-w-lg rounded-xl bg-white border border-slate-200 shadow-xl p-5">
            <div class="flex items-center justify-between mb-3">
                <h3 class="font-semibold text-slate-900">Revisi Jam Attendance</h3>
                <button type="button" onclick="closeReviseModal()" class="text-slate-500 hover:text-slate-700">✕</button>
            </div>
            <p id="reviseWorker" class="text-sm text-slate-600 mb-3"></p>
            <form id="reviseForm" method="POST">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Jam Masuk Aktual</label>
                        <input type="datetime-local" name="check_in_at" id="reviseCheckIn" class="w-full rounded-lg border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500" required>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-slate-600 mb-1">Jam Keluar Aktual</label>
                        <input type="datetime-local" name="check_out_at" id="reviseCheckOut" class="w-full rounded-lg border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500" required>
                    </div>
                </div>
                <div class="mt-3">
                    <label class="block text-xs font-medium text-slate-600 mb-1">Alasan Revisi (wajib)</label>
                    <textarea name="reason" rows="3" required maxlength="1000" class="w-full rounded-lg border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500" placeholder="Contoh: pekerja lupa checkout, dikonfirmasi PIC..."></textarea>
                </div>
                <p class="text-[11px] text-slate-500 mt-2">Revisi akan dicatat (sebelum/sesudah, user, waktu). Data yang sudah disubmit ke finance tidak bisa direvisi.</p>
                <div class="mt-4 flex justify-end gap-2">
                    <button type="button" onclick="closeReviseModal()" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700">Batal</button>
                    <button type="submit" class="rounded-lg bg-amber-600 px-4 py-2 text-sm font-semibold text-white hover:bg-amber-700">Simpan Revisi</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        const checkAll = document.getElementById('checkAll');
        if (checkAll) {
            checkAll.addEventListener('change', function () {
                document.querySelectorAll('.row-check').forEach(cb => cb.checked = checkAll.checked);
            });
        }
        function openReviseModal(id, checkIn, checkOut, name) {
            const modal = document.getElementById('reviseModal');
            document.getElementById('reviseForm').action = @json(url('/attendance-review')) + '/' + id + '/revise';
            document.getElementById('reviseCheckIn').value = checkIn || '';
            document.getElementById('reviseCheckOut').value = checkOut || '';
            document.getElementById('reviseWorker').textContent = 'Pekerja: ' + (name || '-');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }
        function closeReviseModal() {
            const modal = document.getElementById('reviseModal');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }
    </script>
</x-admin-layout>