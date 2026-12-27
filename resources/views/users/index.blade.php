<x-admin-layout title="Kelola Pengguna Internal">
    <div class="space-y-4">
        <div class="rounded-xl border border-slate-200 bg-white p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h1 class="text-lg font-semibold text-slate-900">Kelola Pengguna (Super Admin)</h1>
                <p class="text-sm text-slate-600 mt-1">Buat akun Admin, Finance, HRD, dan PIC. ID Login otomatis dibuat per role; ID Login &amp; password sementara dikirim ke email dan password wajib diganti saat login pertama. Reset password tersedia untuk pengguna yang lupa password.</p>
            </div>
            <a href="{{ route('users.create') }}" class="rounded-lg bg-amber-600 px-4 py-2 text-sm font-semibold text-white hover:bg-amber-700 whitespace-nowrap">+ Tambah User</a>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3">
            <div class="flex flex-wrap gap-2">
                @foreach (['' => 'Semua', 'admin' => 'Admin', 'finance' => 'Finance', 'hrd' => 'HRD', 'pic' => 'PIC'] as $value => $label)
                    <a href="{{ route('users.index', ['role' => $value ?: null, 'q' => $q ?: null]) }}"
                       class="rounded-full px-3 py-1.5 text-xs font-medium {{ $role === $value ? 'bg-amber-500 text-white' : 'bg-white border border-slate-200 text-slate-700 hover:bg-slate-50' }}">{{ $label }}</a>
                @endforeach
            </div>
            <form method="GET" action="{{ route('users.index') }}" class="flex gap-2">
                <input type="hidden" name="role" value="{{ $role }}">
                <input type="text" name="q" value="{{ $q }}" placeholder="Cari ID / nama / email" class="rounded-lg border-slate-300 text-sm w-56">
                <button class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-sm font-medium text-slate-700">Cari</button>
            </form>
        </div>

        <div class="rounded-xl border border-slate-200 bg-white overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-sm">
                    <thead class="bg-slate-50">
                        <tr>
                            <th class="px-4 py-3 text-left font-semibold text-slate-600">ID Login</th>
                            <th class="px-4 py-3 text-left font-semibold text-slate-600">Nama</th>
                            <th class="px-4 py-3 text-left font-semibold text-slate-600">Email</th>
                            <th class="px-4 py-3 text-left font-semibold text-slate-600">Role</th>
                            <th class="px-4 py-3 text-left font-semibold text-slate-600">Divisi PIC</th>
                            <th class="px-4 py-3 text-left font-semibold text-slate-600">Password Sementara</th>
                            <th class="px-4 py-3 text-right font-semibold text-slate-600">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($users as $u)
                            <tr>
                                <td class="px-4 py-3 font-mono text-sm font-semibold text-amber-800 select-all">{{ $u->login_id }}</td>
                                <td class="px-4 py-3 font-medium text-slate-900">{{ $u->name }}</td>
                                <td class="px-4 py-3 text-slate-700">{{ $u->email }}</td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex rounded-full border px-2.5 py-1 text-xs font-medium {{ $u->role?->value === 'super_admin' ? 'bg-amber-50 text-amber-800 border-amber-200' : 'bg-slate-100 text-slate-700 border-slate-200' }}">{{ $u->role?->label() ?? $u->role }}</span>
                                </td>
                                <td class="px-4 py-3 text-slate-700">
                                    @if ($u->role === \App\Enums\UserRole::PIC)
                                        <form method="POST" action="{{ route('users.update-division', $u) }}" class="flex items-center gap-1.5">
                                            @csrf
                                            @method('PATCH')
                                            <select name="pic_division_id" required class="rounded-md border-slate-300 text-xs py-1 max-w-[180px]">
                                                <option value="">- Pilih Divisi -</option>
                                                @foreach ($picDivisions->where('is_active', true) as $division)
                                                    <option value="{{ $division->id }}" @selected($u->pic_division_id === $division->id)>{{ $division->name }}</option>
                                                @endforeach
                                            </select>
                                            <button class="rounded border border-slate-300 px-2 py-1 text-xs font-medium text-slate-700 hover:bg-slate-50">Simpan</button>
                                        </form>
                                    @else
                                        <span class="text-slate-400">-</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-xs">
                                    @if ($u->must_change_password)
                                        <span class="inline-flex rounded-full bg-amber-50 px-2 py-1 font-medium text-amber-800">Menunggu diganti</span>
                                    @else
                                        <span class="text-slate-400">Sudah diganti</span>
                                    @endif
                                    @if ($u->temporary_password_sent_at)
                                        <div class="text-[11px] text-slate-400">{{ $u->temporary_password_sent_at->format('d M Y H:i') }}</div>
                                    @endif
                                </td>
                                <td class="px-4 py-3 text-right whitespace-nowrap">
                                    @if ($u->id !== auth()->user()?->id)
                                        <form method="POST" action="{{ route('users.reset-password', $u) }}" onsubmit="return confirm('Generate password sementara baru untuk {{ addslashes($u->name) }} dan kirim ke {{ addslashes($u->email) }}? Password lama langsung tidak berlaku.');">
                                            @csrf
                                            <button class="rounded-lg border border-amber-300 bg-amber-50 px-3 py-1.5 text-xs font-semibold text-amber-800 hover:bg-amber-100">Reset Password</button>
                                        </form>
                                    @else
                                        <a href="{{ route('password.change') }}" class="text-xs font-medium text-amber-700 hover:underline">Ubah Password Saya</a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="px-4 py-10 text-center text-slate-500">Belum ada pengguna.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-admin-layout>
