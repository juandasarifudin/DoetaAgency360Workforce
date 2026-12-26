<x-admin-layout title="Master Pekerja">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-4">
        <div>
            <p class="text-sm text-slate-600">Kelola data pekerja part-time (Juanda Doeta Agency).</p>
        </div>
        <a href="{{ route('employees.create') }}" class="inline-flex items-center justify-center rounded-lg bg-amber-600 px-4 py-2 text-sm font-semibold text-white hover:bg-amber-700">+ Tambah Pekerja</a>
    </div>

    <div class="rounded-xl border border-slate-200 bg-white p-4 mb-4">
        <form method="GET" class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div class="sm:col-span-2">
                <label class="block text-xs font-medium text-slate-600 mb-1">Cari nama / kode / HP</label>
                <input type="text" name="q" value="{{ $q }}" class="w-full rounded-lg border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500" placeholder="Contoh: JDA-0001 atau nama">
            </div>
            <div>
                <label class="block text-xs font-medium text-slate-600 mb-1">Status</label>
                <select name="status" class="w-full rounded-lg border-slate-300 text-sm focus:border-amber-500 focus:ring-amber-500">
                    <option value="">Semua</option>
                    <option value="active" @selected($status==='active')>Aktif</option>
                    <option value="inactive" @selected($status==='inactive')>Nonaktif</option>
                    <option value="blacklisted" @selected($status==='blacklisted')>Blacklist</option>
                </select>
            </div>
            <div class="sm:col-span-3 flex gap-2">
                <button class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-medium text-white hover:bg-slate-800">Filter</button>
                <a href="{{ route('employees.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Reset</a>
            </div>
        </form>
    </div>

    <div class="rounded-xl border border-slate-200 bg-white overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="bg-slate-50">
                    <tr>
                        <th class="px-4 py-3 text-left font-semibold text-slate-600">Kode</th>
                        <th class="px-4 py-3 text-left font-semibold text-slate-600">Nama</th>
                        <th class="px-4 py-3 text-left font-semibold text-slate-600">HP</th>
                        <th class="px-4 py-3 text-left font-semibold text-slate-600">Bank</th>
                        <th class="px-4 py-3 text-left font-semibold text-slate-600">Status</th>
                        <th class="px-4 py-3 text-right font-semibold text-slate-600">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($employees as $employee)
                        <tr class="hover:bg-slate-50">
                            <td class="px-4 py-3 font-medium text-slate-900 whitespace-nowrap">{{ $employee->employee_code }}</td>
                            <td class="px-4 py-3">
                                <div class="font-medium text-slate-900">{{ $employee->full_name }}</div>
                                @if ($employee->notes)
                                    <div class="text-xs text-slate-500 mt-0.5">{{ $employee->notes }}</div>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-slate-700 whitespace-nowrap">{{ $employee->phone ?: '-' }}</td>
                            <td class="px-4 py-3 text-slate-700">
                                @if ($employee->bank_name || $employee->bank_account_no)
                                    <div>{{ $employee->bank_name ?: '-' }}</div>
                                    <div class="text-xs text-slate-500">{{ $employee->bank_account_no }} {{ $employee->bank_account_name ? '· '.$employee->bank_account_name : '' }}</div>
                                @else
                                    <span class="text-slate-400">-</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                @php
                                    $statusMap = [
                                        'active' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
                                        'inactive' => 'bg-slate-100 text-slate-700 border-slate-200',
                                        'blacklisted' => 'bg-red-50 text-red-700 border-red-200',
                                    ];
                                    $statusLabel = ['active' => 'Aktif', 'inactive' => 'Nonaktif', 'blacklisted' => 'Blacklist'];
                                @endphp
                                <span class="inline-flex rounded-full border px-2.5 py-1 text-xs font-medium {{ $statusMap[$employee->status] ?? 'bg-slate-100 text-slate-700 border-slate-200' }}">
                                    {{ $statusLabel[$employee->status] ?? $employee->status }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-right whitespace-nowrap">
                                <a href="{{ route('employees.edit', $employee) }}" class="text-amber-700 hover:text-amber-800 font-medium">Edit</a>
                                <form action="{{ route('employees.destroy', $employee) }}" method="POST" class="inline" onsubmit="return confirm('Hapus pekerja ini? Data akan di-soft delete.');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="ml-3 text-red-600 hover:text-red-700 font-medium">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-10 text-center text-slate-500">Belum ada data pekerja.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($employees->hasPages())
            <div class="px-4 py-3 border-t border-slate-200">{{ $employees->links() }}</div>
        @endif
    </div>
</x-admin-layout>
