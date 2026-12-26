<x-admin-layout title="Edit Pekerja">
    <div class="max-w-3xl">
        <div class="mb-4">
            <a href="{{ route('employees.index') }}" class="text-sm text-amber-700 hover:text-amber-800">&larr; Kembali ke daftar</a>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-5 sm:p-6">
            <form method="POST" action="{{ route('employees.update', $employee) }}" class="space-y-4">
                @csrf
                @method('PUT')
                @include('employees._form')
                <div class="flex items-center gap-3 pt-2">
                    <button type="submit" class="rounded-lg bg-amber-600 px-4 py-2 text-sm font-semibold text-white hover:bg-amber-700">Update</button>
                    <a href="{{ route('employees.index') }}" class="rounded-lg border border-slate-300 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Batal</a>
                </div>
            </form>
        </div>
    </div>
</x-admin-layout>
