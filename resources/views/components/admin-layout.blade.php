<x-app-layout :title="$title ?? null">
    @php
        $user = auth()->user();
        $nav = [
            ['label' => 'Dashboard', 'route' => 'dashboard', 'roles' => ['super_admin','admin','recruitment','pic','hrd','finance','worker']],
            ['label' => 'Verifikasi Registrasi', 'route' => 'registration.verifications.index', 'roles' => ['super_admin','admin']],
            ['label' => 'Token Registrasi', 'route' => 'registration.token.index', 'roles' => ['super_admin','admin'], 'permission' => 'token'],
            ['label' => 'Pengaturan', 'route' => 'settings.index', 'roles' => ['super_admin']],
            ['label' => 'Kelola Pengguna', 'route' => 'users.index', 'roles' => ['super_admin']],
            ['label' => 'Divisi PIC', 'route' => 'pic-divisions.index', 'roles' => ['super_admin']],
            ['label' => 'Pekerja', 'route' => 'employees.index', 'roles' => ['super_admin','admin','recruitment']],
            ['label' => 'Divisi', 'route' => 'divisions.index', 'roles' => ['super_admin','admin','recruitment']],
            ['label' => 'Manpower Request', 'route' => 'manpower-requests.index', 'roles' => ['super_admin','admin','recruitment']],
            ['label' => 'Roster', 'route' => 'roster.index', 'roles' => ['super_admin','admin','recruitment','pic','hrd']],
            ['label' => 'Mode Absensi (PIC)', 'route' => 'pic.attendance.index', 'roles' => ['super_admin','admin','recruitment','pic','hrd']],
            ['label' => 'Review Absensi (HRD)', 'route' => 'attendance-review.index', 'roles' => ['super_admin','admin','recruitment','hrd']],
            ['label' => 'Batch Payroll / Payment Pending', 'route' => 'finance.batches.index', 'roles' => ['super_admin','admin','finance']],
            ['label' => 'Booking Slot', 'route' => 'worker.slots.index', 'roles' => ['worker']],
            ['label' => 'Check-in/Out', 'route' => 'worker.attendance.show', 'roles' => ['worker']],
            ['label' => 'Pendapatan Saya', 'route' => 'worker.earnings.index', 'roles' => ['worker']],
        ];
        $role = $user?->role?->value ?? $user?->role;
    @endphp
    <div class="min-h-screen">
        <div class="md:flex">
            <aside class="hidden md:flex md:w-64 md:flex-col md:fixed md:inset-y-0 bg-slate-900 text-slate-100">
                <div class="px-5 py-5 border-b border-slate-800">
                    <p class="text-xs uppercase tracking-wide text-amber-400 font-semibold">Juanda Doeta Agency</p>
                    <p class="text-lg font-bold mt-1">Doeta 360 Workforce</p>
                </div>
                <nav class="flex-1 px-3 py-4 space-y-1">
                    @foreach ($nav as $item)
                        @if (in_array($role, $item['roles'], true) && Route::has($item['route']) && (! isset($item['permission']) || $item['permission'] !== 'token' || $user?->canManageRegistrationToken()))
                            <a href="{{ route($item['route']) }}"
                               class="block rounded-lg px-3 py-2 text-sm font-medium {{ request()->routeIs($item['route'].'*') ? 'bg-amber-500 text-white' : 'text-slate-200 hover:bg-slate-800' }}">
                                {{ $item['label'] }}
                            </a>
                        @endif
                    @endforeach
                </nav>
                <div class="px-4 py-4 border-t border-slate-800 text-xs text-slate-400">
                    <div class="font-medium text-slate-200">{{ $user?->name }}</div>
                    <div class="capitalize">{{ str_replace('_',' ', $role ?? '-') }}</div>
                    <div class="mt-1 font-mono text-amber-300">ID: {{ $user?->login_id }}</div>
                </div>
            </aside>

            <div class="md:pl-64 flex-1">
                <header class="sticky top-0 z-10 bg-white/95 backdrop-blur border-b border-slate-200">
                    <div class="px-4 sm:px-6 py-3 flex items-center justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <div class="md:hidden">
                                <p class="text-sm font-bold text-slate-900">Doeta 360 Workforce</p>
                                <p class="text-[11px] text-slate-500">Juanda Doeta Agency</p>
                            </div>
                            <h1 class="hidden md:block text-lg font-semibold text-slate-900">{{ $title ?? 'Dashboard' }}</h1>
                        </div>
                        <div class="flex items-center gap-3">
                            <span class="hidden sm:inline text-sm text-slate-600">{{ $user?->name }}</span>
                            <a href="{{ route('password.change') }}" class="text-sm font-medium text-amber-700 hover:text-amber-800">Ubah Password</a>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="rounded-lg border border-slate-300 px-3 py-1.5 text-sm font-medium text-slate-700 hover:bg-slate-50">Keluar</button>
                            </form>
                        </div>
                    </div>
                    <div class="md:hidden px-4 pb-3 flex gap-2 overflow-x-auto">
                        @foreach ($nav as $item)
                            @if (in_array($role, $item['roles'], true) && Route::has($item['route']) && (! isset($item['permission']) || $item['permission'] !== 'token' || $user?->canManageRegistrationToken()))
                                <a href="{{ route($item['route']) }}"
                                   class="whitespace-nowrap rounded-full px-3 py-1.5 text-xs font-medium {{ request()->routeIs($item['route'].'*') ? 'bg-amber-500 text-white' : 'bg-slate-100 text-slate-700' }}">
                                    {{ $item['label'] }}
                                </a>
                            @endif
                        @endforeach
                    </div>
                </header>

                <main class="px-4 sm:px-6 py-6">
                    <div class="md:hidden mb-4">
                        <h1 class="text-xl font-semibold text-slate-900">{{ $title ?? 'Dashboard' }}</h1>
                    </div>

                    @if (session('temporary_password'))
                        <div class="mb-4 rounded-xl border border-amber-300 bg-amber-50 p-4 space-y-1">
                            <p class="text-sm font-semibold text-amber-900">Password Sementara (tampil sekali — salin sekarang)</p>
                            <p class="text-xs text-amber-800">Untuk: {{ session('temporary_password_for') }} &middot; {{ session('temporary_password_email_sent') ? 'ID Login & password sudah dikirim ke email.' : 'Pengiriman email gagal; salin ID & password berikut dan sampaikan secara aman.' }}</p>
                            @if (session('temporary_password_login_id'))
                                <p class="text-xs text-amber-900">ID Login: <span class="font-mono font-bold text-sm select-all">{{ session('temporary_password_login_id') }}</span></p>
                            @endif
                            <p class="font-mono text-xl font-bold tracking-widest text-slate-900 select-all">{{ session('temporary_password') }}</p>
                            <p class="text-[11px] text-amber-800">Password tidak disimpan dalam bentuk teks biasa. User wajib menggantinya saat login pertama.</p>
                        </div>
                    @endif
                    @if (session('warning'))
                        <div class="mb-4 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">{{ session('warning') }}</div>
                    @endif
                    @if (session('success'))
                        <div class="mb-4 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">{{ session('success') }}</div>
                    @endif
                    @if ($errors->any())
                        <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                            <ul class="list-disc pl-5 space-y-1">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    {{ $slot }}
                </main>
            </div>
        </div>
    </div>
</x-app-layout>