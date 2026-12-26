<x-admin-layout title="Verifikasi Registrasi Pekerja">
    @php($user = auth()->user())
    <div class="space-y-4">
        <div class="rounded-xl border border-slate-200 bg-white p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="text-lg font-semibold text-slate-900">Verifikasi Registrasi Pekerja</h1>
                <p class="text-sm text-slate-600 mt-1">Cocokkan Nama Lengkap, Alamat KTP, dan Nama Pemilik Rekening dengan foto KTP. File KTP dihapus permanen setelah keputusan.</p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('registration.manual.create') }}" class="rounded-lg bg-amber-600 px-4 py-2 text-sm font-semibold text-white hover:bg-amber-700">Tambah Pekerja Manual</a>
                @if ($user->canManageRegistrationToken())
                    <a href="{{ route('registration.token.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Token Registrasi</a>
                @endif
                @if ($user->role?->value === 'super_admin')
                    <a href="{{ route('settings.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Pengaturan</a>
                @endif
            </div>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap gap-2">
                @foreach (['pending' => 'Pending ('.$counts['pending'].')', 'approved' => 'Approved ('.$counts['approved'].')', 'rejected' => 'Rejected ('.$counts['rejected'].')', 'all' => 'Semua'] as $value => $label)
                    <a href="{{ route('registration.verifications.index', ['status' => $value, 'q' => $q ?: null]) }}"
                       class="rounded-full px-3 py-1.5 text-xs font-medium {{ $status === $value ? 'bg-amber-500 text-white' : 'bg-white border border-slate-200 text-slate-700 hover:bg-slate-50' }}">{{ $label }}</a>
                @endforeach
            </div>
            <form method="GET" action="{{ route('registration.verifications.index') }}" class="flex gap-2">
                <input type="hidden" name="status" value="{{ $status }}">
                <input type="text" name="q" value="{{ $q }}" placeholder="Cari nama / kode / email" class="rounded-lg border-slate-300 text-sm w-56">
                <button class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm font-medium text-slate-700">Cari</button>
            </form>
        </div>

        @if ($status === 'pending')
            @forelse ($employees as $employee)
                <div class="rounded-xl border border-slate-200 bg-white overflow-hidden">
                    <div class="border-b border-slate-100 bg-slate-50 px-5 py-3 flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <span class="font-semibold text-slate-900">{{ $employee->full_name }}</span>
                            <span class="ml-2 text-xs text-slate-500">{{ $employee->employee_code }}</span>
                        </div>
                        <span class="inline-flex rounded-full border border-amber-200 bg-amber-50 px-2.5 py-1 text-xs font-medium text-amber-800">Pending Verifikasi</span>
                    </div>
                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5 p-5">
                        <div class="space-y-3">
                            <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Foto KTP (Privat, Admin Only)</p>
                            @if ($employee->ktp_path)
                                <img src="{{ route('registration.verifications.ktp', $employee) }}" alt="Foto KTP {{ $employee->full_name }}"
                                    class="w-full rounded-lg border border-slate-200 max-h-96 object-contain bg-slate-100">
                            @else
                                <div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-6 text-sm text-amber-800">File KTP tidak tersedia (mungkin sudah dihapus permanen). Keputusan tetap dapat diambil jika diperlukan.</div>
                            @endif
                        </div>
                        <div class="space-y-4 text-sm">
                            <dl class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div><dt class="text-xs text-slate-500">Nama Lengkap</dt><dd class="font-medium text-slate-900">{{ $employee->full_name }}</dd></div>
                                <div><dt class="text-xs text-slate-500">Email</dt><dd class="text-slate-800">{{ $employee->email }}</dd></div>
                                <div class="sm:col-span-2"><dt class="text-xs text-slate-500">Alamat Sesuai KTP</dt><dd class="text-slate-800 whitespace-pre-line">{{ $employee->address_ktp }}</dd></div>
                                <div><dt class="text-xs text-slate-500">Nama Bank</dt><dd class="text-slate-800">{{ $employee->bank_name }}</dd></div>
                                <div><dt class="text-xs text-slate-500">Nomor Rekening</dt><dd class="text-slate-800 font-mono">{{ $employee->bank_account_no }}</dd></div>
                                <div><dt class="text-xs text-slate-500">Nama Pemilik Rekening</dt><dd class="font-medium text-slate-900">{{ $employee->bank_account_name }}</dd></div>
                                <div><dt class="text-xs text-slate-500">WhatsApp</dt><dd class="text-slate-800">{{ $employee->whatsapp }}</dd></div>
                                <div><dt class="text-xs text-slate-500">Kontak Darurat</dt><dd class="text-slate-800">{{ $employee->emergency_contact_name }} ({{ $employee->emergency_contact_phone }})</dd></div>
                                <div><dt class="text-xs text-slate-500">Pendidikan Terakhir</dt><dd class="text-slate-800">{{ $employee->education }}</dd></div>
                                <div><dt class="text-xs text-slate-500">Tanggal Pertama Bekerja</dt><dd class="text-slate-800">{{ $employee->first_work_date?->format('d M Y') ?? '-' }}</dd></div>
                            </dl>

                            <form method="POST" action="{{ route('registration.verifications.approve', $employee) }}"
                                class="rounded-lg border border-emerald-200 bg-emerald-50 p-4 space-y-3"
                                onsubmit="return confirm('Setujui registrasi ini? Foto KTP akan dihapus permanen.');">
                                @csrf
                                <p class="font-semibold text-emerald-900">Setujui &amp; Verifikasi KTP</p>
                                <label class="flex items-start gap-2 text-emerald-900">
                                    <input type="checkbox" name="ktp_name_match" value="1" required class="mt-0.5 rounded border-emerald-400">
                                    <span>Nama lengkap sesuai KTP cocok</span>
                                </label>
                                <label class="flex items-start gap-2 text-emerald-900">
                                    <input type="checkbox" name="ktp_address_match" value="1" required class="mt-0.5 rounded border-emerald-400">
                                    <span>Alamat sesuai KTP cocok</span>
                                </label>
                                <label class="flex items-start gap-2 text-emerald-900">
                                    <input type="checkbox" name="ktp_account_holder_match" value="1" required class="mt-0.5 rounded border-emerald-400">
                                    <span>Nama pemilik rekening sesuai KTP cocok</span>
                                </label>
                                <input type="text" name="verification_note" maxlength="500" placeholder="Catatan verifikasi (opsional)"
                                    class="w-full rounded-lg border-emerald-300 text-sm focus:border-emerald-500 focus:ring-emerald-500">
                                <button type="submit" class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700">Approve &amp; Hapus KTP</button>
                            </form>

                            <form method="POST" action="{{ route('registration.verifications.reject', $employee) }}"
                                class="rounded-lg border border-rose-200 bg-rose-50 p-4 space-y-2"
                                onsubmit="return confirm('Tolak registrasi ini? Foto KTP akan dihapus permanen.');">
                                @csrf
                                <p class="font-semibold text-rose-900">Tolak Registrasi (Final)</p>
                                <input type="text" name="reason" required maxlength="1000" placeholder="Alasan penolakan (wajib)"
                                    class="w-full rounded-lg border-rose-300 text-sm focus:border-rose-500 focus:ring-rose-500">
                                <button type="submit" class="rounded-lg bg-rose-600 px-4 py-2 text-sm font-semibold text-white hover:bg-rose-700">Reject &amp; Hapus KTP</button>
                            </form>
                        </div>
                    </div>
                </div>
            @empty
                <div class="rounded-xl border border-slate-200 bg-white p-10 text-center text-sm text-slate-500">Tidak ada registrasi Pending.</div>
            @endforelse
        @else
            <div class="rounded-xl border border-slate-200 bg-white overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50">
                            <tr>
                                <th class="px-4 py-3 text-left font-semibold text-slate-600">Kode</th>
                                <th class="px-4 py-3 text-left font-semibold text-slate-600">Nama</th>
                                <th class="px-4 py-3 text-left font-semibold text-slate-600">Email</th>
                                <th class="px-4 py-3 text-left font-semibold text-slate-600">Bank</th>
                                <th class="px-4 py-3 text-left font-semibold text-slate-600">Status</th>
                                <th class="px-4 py-3 text-left font-semibold text-slate-600">Keputusan</th>
                                <th class="px-4 py-3 text-left font-semibold text-slate-600">Verifikasi KTP</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse ($employees as $employee)
                                <tr>
                                    <td class="px-4 py-3 font-mono text-slate-700">{{ $employee->employee_code }}</td>
                                    <td class="px-4 py-3 font-medium text-slate-900">{{ $employee->full_name }}</td>
                                    <td class="px-4 py-3 text-slate-700">{{ $employee->email ?? '-' }}</td>
                                    <td class="px-4 py-3 text-slate-700">{{ $employee->bank_name ?? '-' }}</td>
                                    <td class="px-4 py-3">
                                        <span class="inline-flex rounded-full border px-2.5 py-1 text-xs font-medium {{ $employee->registration_status === 'approved' ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-rose-50 text-rose-700 border-rose-200' }}">{{ ucfirst($employee->registration_status) }}</span>
                                    </td>
                                    <td class="px-4 py-3 text-xs text-slate-600">
                                        {{ $employee->registrationDecider?->name ?? '-' }}
                                        <div>{{ $employee->registration_decision_at?->format('d M Y H:i') }}</div>
                                        @if ($employee->registration_rejection_reason)
                                            <div class="text-rose-700">{{ $employee->registration_rejection_reason }}</div>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-xs text-slate-600">
                                        @if ($employee->ktp_verified_at)
                                            {{ $employee->ktpVerifier?->name ?? '-' }}<div>{{ $employee->ktp_verified_at->format('d M Y H:i') }}</div>
                                            <div class="text-emerald-700">KTP dihapus permanen</div>
                                        @else
                                            <span class="text-slate-400">Manual (tanpa KTP)</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="7" class="px-4 py-10 text-center text-slate-500">Tidak ada data.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($employees->hasPages())
                    <div class="px-4 py-3 border-t border-slate-200">{{ $employees->links() }}</div>
                @endif
            </div>
        @endif

        @if ($employees->hasPages() && $status === 'pending')
            <div>{{ $employees->links() }}</div>
        @endif
    </div>
</x-admin-layout>
