<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use App\Services\PayrollConfigService;
use App\Services\PayrollService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class PayrollSettingsTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(UserRole $role, string $email): User
    {
        return User::create([
            'name' => $role->label().' Setting',
            'email' => $email,
            'password' => 'password',
            'role' => $role->value,
            'is_active' => true,
        ]);
    }

    public function test_default_rules_match_original_specification(): void
    {
        $config = app(PayrollConfigService::class)->config();

        $this->assertSame([
            'night_start_hour' => 21,
            'client_day_base' => 175000,
            'client_night_base' => 210000,
            'client_day_ot' => 19400,
            'client_night_ot' => 23300,
            'client_admin_fee' => 6000,
            'worker_base' => 150000,
            'worker_ot' => 15000,
            'prorated_under_hours' => 8,
            'overtime_after_hours' => 9,
            'worker_ot_from_hour' => 11,
        ], $config);

        $day = app(PayrollService::class)->calculate(Carbon::parse('2026-12-10 08:00:00'), Carbon::parse('2026-12-10 17:00:00'));
        $this->assertFalse($day['is_night_shift']);
        $this->assertSame(175000 + 6000, $day['client_total_amount']);

        $night = app(PayrollService::class)->calculate(Carbon::parse('2026-12-10 21:00:00'), Carbon::parse('2026-12-11 06:00:00'));
        $this->assertTrue($night['is_night_shift']);
        $this->assertSame(210000 + 6000, $night['client_total_amount']);
    }

    public function test_super_admin_can_change_night_start_hour_and_all_rates_and_old_snapshots_stay_intact(): void
    {
        $super = $this->makeUser(UserRole::SUPER_ADMIN, 'super.rules@example.test');
        $admin = $this->makeUser(UserRole::ADMIN, 'admin.rules@example.test');

        $old = app(PayrollService::class)->calculate(Carbon::parse('2026-12-10 19:00:00'), Carbon::parse('2026-12-11 04:00:00'));
        $this->assertFalse($old['is_night_shift']); // 19:00 < 21:00
        $this->assertSame(175000 + 6000, $old['client_total_amount']);

        $this->actingAs($admin)
            ->post(route('settings.payroll-rules.update'), app(PayrollConfigService::class)->config())
            ->assertForbidden();

        $this->actingAs($super)
            ->get(route('settings.index'))
            ->assertOk()
            ->assertSee('Jam Mulai Shift Malam')
            ->assertSee('21:00');

        $payload = [
            'night_start_hour' => 18,
            'client_day_base' => 180000,
            'client_night_base' => 220000,
            'client_day_ot' => 20000,
            'client_night_ot' => 25000,
            'client_admin_fee' => 7000,
            'worker_base' => 160000,
            'worker_ot' => 16000,
            'prorated_under_hours' => 7,
            'overtime_after_hours' => 8,
            'worker_ot_from_hour' => 10,
        ];

        $this->actingAs($super)
            ->post(route('settings.payroll-rules.update'), $payload)
            ->assertSessionHas('success');

        // 19:00 now counts as night (10h: 19:00 -> 05:00), 2h OT after 8h; worker OT from 10th hour
        $new = app(PayrollService::class)->calculate(Carbon::parse('2026-12-10 19:00:00'), Carbon::parse('2026-12-11 05:00:00'));
        $this->assertTrue($new['is_night_shift']);
        $this->assertSame(220000, $new['client_base_amount']);
        $this->assertSame(2, $new['client_ot_hours']);
        $this->assertSame(25000, $new['client_ot_rate']);
        $this->assertSame(7000, $new['client_admin_fee']);
        $this->assertSame(277000, $new['client_total_amount']);
        $this->assertSame(160000 + 16000, $new['worker_total_amount']);

        $snapshot = json_decode($new['rate_snapshot'], true);
        $this->assertSame('18:00', $snapshot['rules']['night_shift_if_checkin_at_or_after']);
        $this->assertSame(220000, $snapshot['rules']['client_night_base_9h']);

        $oldSnapshot = json_decode($old['rate_snapshot'], true);
        $this->assertSame('21:00', $oldSnapshot['rules']['night_shift_if_checkin_at_or_after']);
        $this->assertSame(175000, $oldSnapshot['rules']['client_day_base_9h']);
    }

    public function test_validation_rejects_inconsistent_hour_thresholds(): void
    {
        $super = $this->makeUser(UserRole::SUPER_ADMIN, 'super.validate@example.test');
        $payload = array_merge(app(PayrollConfigService::class)->config(), [
            'prorated_under_hours' => 10,
            'overtime_after_hours' => 9,
        ]);

        $this->actingAs($super)
            ->post(route('settings.payroll-rules.update'), $payload)
            ->assertSessionHasErrors('prorated_under_hours');
    }
}
