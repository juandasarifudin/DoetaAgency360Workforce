<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\PayrollConfigService;
use App\Services\TransferFeeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function index(TransferFeeService $fees, PayrollConfigService $payrollConfig): View
    {
        $feeConfig = $fees->config();
        $payrollRules = $payrollConfig->config();
        $admins = User::query()->where('role', 'admin')->orderBy('name')->get();
        $auditLogs = AuditLog::query()->with('actor')->orderByDesc('created_at')->orderByDesc('id')->limit(30)->get();

        return view('settings.index', compact('feeConfig', 'payrollRules', 'admins', 'auditLogs'));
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

    public function updatePayrollRules(Request $request, PayrollConfigService $payrollConfig): RedirectResponse
    {
        abort_unless($request->user()->role?->value === 'super_admin', 403, 'Hanya Super Admin yang dapat mengubah aturan payroll.');

        $data = $request->validate([
            'night_start_hour' => ['required', 'integer', 'min:0', 'max:23'],
            'client_day_base' => ['required', 'integer', 'min:0', 'max:10000000'],
            'client_night_base' => ['required', 'integer', 'min:0', 'max:10000000'],
            'client_day_ot' => ['required', 'integer', 'min:0', 'max:1000000'],
            'client_night_ot' => ['required', 'integer', 'min:0', 'max:1000000'],
            'client_admin_fee' => ['required', 'integer', 'min:0', 'max:1000000'],
            'worker_base' => ['required', 'integer', 'min:0', 'max:10000000'],
            'worker_ot' => ['required', 'integer', 'min:0', 'max:1000000'],
            'prorated_under_hours' => ['required', 'integer', 'min:1', 'max:12'],
            'overtime_after_hours' => ['required', 'integer', 'min:1', 'max:16'],
            'worker_ot_from_hour' => ['required', 'integer', 'min:2', 'max:24'],
        ], [
            'night_start_hour.required' => 'Jam mulai shift malam wajib diisi.',
        ]);

        if ((int) $data['prorated_under_hours'] > (int) $data['overtime_after_hours']) {
            return back()->withErrors(['prorated_under_hours' => 'Batas prorata tidak boleh lebih besar dari batas mulai OT.'])->withInput();
        }
        if ((int) $data['worker_ot_from_hour'] <= (int) $data['overtime_after_hours']) {
            return back()->withErrors(['worker_ot_from_hour' => 'Jam mulai OT pekerja harus lebih besar dari batas OT client.'])->withInput();
        }

        $before = $payrollConfig->config();
        $after = array_map('intval', $data);

        AppSetting::setValue(PayrollConfigService::SETTING_KEY, $after, $request->user()->id);

        AuditLogger::log('settings.payroll_rules_updated', $request->user()->id, 'app_setting', null, [
            'before' => $before,
            'after' => $after,
        ]);

        return back()->with('success', 'Aturan shift malam & tarif payroll berhasil diperbarui. Berlaku untuk perhitungan baru; payroll yang sudah disubmit tetap memakai snapshot tarif lama.');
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
