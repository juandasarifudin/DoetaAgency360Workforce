<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\TransferFeeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function index(TransferFeeService $fees): View
    {
        $feeConfig = $fees->config();
        $admins = User::query()->where('role', 'admin')->orderBy('name')->get();
        $auditLogs = AuditLog::query()->with('actor')->orderByDesc('created_at')->orderByDesc('id')->limit(30)->get();

        return view('settings.index', compact('feeConfig', 'admins', 'auditLogs'));
    }

    public function updateTransferFee(Request $request): RedirectResponse
    {
        abort_unless($request->user()->isAdmin() && $request->user()->role?->value === 'super_admin', 403, 'Hanya Super Admin yang dapat mengubah parameter biaya transfer.');

        $data = $request->validate([
            'bca_fee' => ['required', 'integer', 'min:0', 'max:100000'],
            'non_bca_fee' => ['required', 'integer', 'min:0', 'max:100000'],
        ], [
            'bca_fee.required' => 'Biaya transfer BCA wajib diisi.',
            'non_bca_fee.required' => 'Biaya transfer non-BCA wajib diisi.',
        ]);

        $before = app(TransferFeeService::class)->config();
        $after = ['bca' => (int) $data['bca_fee'], 'non_bca' => (int) $data['non_bca_fee']];

        AppSetting::setValue(TransferFeeService::SETTING_KEY, $after, $request->user()->id);

        AuditLogger::log('settings.transfer_fee_updated', $request->user()->id, 'app_setting', null, [
            'before' => $before,
            'after' => $after,
        ]);

        return back()->with('success', 'Parameter biaya administrasi transfer berhasil diperbarui. Berlaku untuk transaksi gajian berikutnya.');
    }

    public function updateTokenPermission(Request $request, User $user): RedirectResponse
    {
        abort_unless($request->user()->role?->value === 'super_admin', 403, 'Hanya Super Admin yang dapat mengatur izin token registrasi.');
        abort_unless($user->role?->value === 'admin', 422, 'Izin token registrasi hanya dapat diberikan kepada role Admin.');

        $data = $request->validate([
            'can_manage_registration_token' => ['required', 'boolean'],
        ]);

        $user->update(['can_manage_registration_token' => (bool) $data['can_manage_registration_token']]);

        AuditLogger::log('settings.token_permission_updated', $request->user()->id, 'user', $user->id, [
            'target_user' => $user->email,
            'can_manage_registration_token' => (bool) $data['can_manage_registration_token'],
        ]);

        return back()->with('success', "Izin pengelolaan token registrasi untuk {$user->name} berhasil diperbarui.");
    }
}
