<?php

namespace App\Http\Controllers;

use App\Enums\UserRole;
use App\Models\PicDivision;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\TemporaryPasswordService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserManagementController extends Controller
{
    /**
     * @return list<string>
     */
    private function assignableRoleValues(): array
    {
        return array_map(static fn (UserRole $role): string => $role->value, UserRole::assignableBySuperAdmin());
    }

    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $role = (string) $request->query('role', '');

        $users = User::query()
            ->with('picDivision')
            ->whereIn('role', array_merge($this->assignableRoleValues(), [UserRole::SUPER_ADMIN->value]))
            ->when($q !== '', function ($sub) use ($q) {
                $sub->where(function ($inner) use ($q) {
                    $inner->where('name', 'like', "%{$q}%")
                        ->orWhere('login_id', 'like', "%{$q}%")
                        ->orWhere('email', 'like', "%{$q}%");
                });
            })
            ->when(in_array($role, $this->assignableRoleValues(), true), fn ($sub) => $sub->where('role', $role))
            ->orderBy('role')
            ->orderBy('name')
            ->get()
            ->sortBy(static fn (User $u): int => array_search($u->role?->value, ['super_admin', 'admin', 'hrd', 'finance', 'pic'], true) ?: 99)
            ->values();

        $picDivisions = PicDivision::query()->orderBy('name')->get();

        return view('users.index', compact('users', 'q', 'role', 'picDivisions'));
    }

    public function create(): View
    {
        return view('users.create', [
            'roles' => UserRole::assignableBySuperAdmin(),
            'picDivisions' => PicDivision::query()->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request, TemporaryPasswordService $passwords): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'role' => ['required', Rule::in($this->assignableRoleValues())],
            'email' => ['required', 'email', 'max:150', 'unique:users,email'],
            'pic_division_id' => [
                'required_if:role,pic',
                'nullable',
                'integer',
                Rule::exists('pic_divisions', 'id')->where('is_active', true),
            ],
        ], [
            'name.required' => 'Nama wajib diisi.',
            'role.required' => 'Role wajib dipilih.',
            'email.required' => 'Email wajib diisi.',
            'email.unique' => 'Email ini sudah terdaftar.',
            'pic_division_id.required_if' => 'Nama Divisi wajib dipilih untuk role PIC.',
        ]);

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'role' => $data['role'],
            'is_active' => true,
            'password' => Str::random(40), // replaced immediately by issued temporary password
            'pic_division_id' => $data['role'] === UserRole::PIC->value ? (int) $data['pic_division_id'] : null,
            'must_change_password' => true,
        ]);

        $result = $passwords->issue($user, $request->user()->id, 'initial_create');

        return redirect()->route('users.index')
            ->with('success', "User {$user->name} (ID Login: {$user->login_id}, {$user->role?->label()}) berhasil dibuat. ID Login & password sementara telah dikirim ke {$user->email}.")
            ->with('temporary_password', $result['plain'])
            ->with('temporary_password_for', "{$user->name} ({$user->email})")
            ->with('temporary_password_login_id', $user->login_id)
            ->with('temporary_password_email_sent', $result['email_sent']);
    }

    public function resetPassword(Request $request, User $user, TemporaryPasswordService $passwords): RedirectResponse
    {
        abort_if($user->id === $request->user()->id, 422, 'Gunakan menu Ubah Password untuk akun Anda sendiri.');

        $result = $passwords->issue($user, $request->user()->id, 'forgot_password_reset');

        return redirect()->route('users.index')
            ->with('success', "Password sementara baru untuk {$user->name} (ID Login: {$user->login_id}) telah dibuat dan dikirim ke {$user->email}.")
            ->with('temporary_password', $result['plain'])
            ->with('temporary_password_for', "{$user->name} ({$user->email})")
            ->with('temporary_password_login_id', $user->login_id)
            ->with('temporary_password_email_sent', $result['email_sent']);
    }

    public function updateDivision(Request $request, User $user): RedirectResponse
    {
        abort_unless($user->role === UserRole::PIC, 422, 'Penugasan divisi hanya berlaku untuk role PIC.');

        $data = $request->validate([
            'pic_division_id' => [
                'required',
                'integer',
                Rule::exists('pic_divisions', 'id')->where('is_active', true),
            ],
        ], [
            'pic_division_id.required' => 'Nama Divisi wajib dipilih.',
        ]);

        $before = $user->picDivision?->name;
        $user->update(['pic_division_id' => (int) $data['pic_division_id']]);
        $user->load('picDivision');

        AuditLogger::log('user.pic_division_updated', $request->user()->id, 'user', $user->id, [
            'target_email' => $user->email,
            'before' => $before,
            'after' => $user->picDivision?->name,
        ]);

        return back()->with('success', "Divisi PIC {$user->name} diperbarui menjadi {$user->picDivision?->name}.");
    }
}
