<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Attendance;
use App\Models\Division;
use App\Models\Employee;
use App\Models\Location;
use App\Models\ManpowerRequest;
use App\Models\ManpowerRequestItem;
use App\Models\PayrollBatch;
use App\Models\ShiftAssignment;
use App\Models\ShiftSlot;
use App\Models\User;
use App\Services\PayrollService;
use App\Services\TransferFeeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TransferFeeTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(UserRole $role, string $email): User
    {
        return User::create([
            'name' => $role->label().' Fee',
            'email' => $email,
            'password' => Hash::make('password'),
            'role' => $role->value,
            'is_active' => true,
        ]);
    }

    private function makeWorker(string $code, string $bank, string $email): Employee
    {
        $user = User::create([
            'name' => $code,
            'email' => $email,
            'password' => Hash::make('password'),
            'role' => UserRole::WORKER->value,
            'is_active' => true,
        ]);

        return Employee::create([
            'user_id' => $user->id,
            'employee_code' => $code,
            'full_name' => 'Pekerja '.$code,
            'bank_name' => $bank,
            'bank_account_no' => '9001234567',
            'bank_account_name' => 'Pekerja '.$code,
            'status' => 'active',
            'registration_status' => 'approved',
        ]);
    }

    /**
     * Create 2 attendances (2 workdays) per worker with 9h check-in/out.
     *
     * @return array{0: array<int>, 1: Employee, 2: Employee}
     */
    private function seedAttendances(string $dateFrom): array
    {
        $location = Location::firstOrCreate(['name' => 'Lokasi Uji'], ['is_active' => true]);
        $division = Division::firstOrCreate(['location_id' => $location->id, 'name' => 'Divisi Uji']);
        $request = ManpowerRequest::create([
            'location_id' => $location->id,
            'request_date' => $dateFrom,
            'work_date' => $dateFrom,
            'status' => 'published',
        ]);
        $item = ManpowerRequestItem::create([
            'manpower_request_id' => $request->id,
            'division_id' => $division->id,
            'start_time' => '08:00:00',
            'end_time' => '17:00:00',
            'required_qty' => 2,
        ]);

        $tag = str_replace('-', '', $dateFrom);
        $bca = $this->makeWorker('JDA-8'.$tag, 'BCA', 'bca.fee.'.$tag.'@example.test');
        $nonBca = $this->makeWorker('JDA-9'.$tag, 'Bank Mandiri', 'mandiri.fee.'.$tag.'@example.test');
        $slotNo = 0;
        $attendanceIds = [];

        foreach ([$bca, $nonBca] as $employee) {
            foreach ([0, 1] as $dayOffset) {
                $date = \Illuminate\Support\Carbon::parse($dateFrom)->addDays($dayOffset)->toDateString();
                $slotNo++;
                $slot = ShiftSlot::create([
                    'manpower_request_item_id' => $item->id,
                    'location_id' => $location->id,
                    'division_id' => $division->id,
                    'work_date' => $date,
                    'start_time' => '08:00:00',
                    'end_time' => '17:00:00',
                    'slot_no' => $slotNo,
                    'status' => 'filled',
                ]);
                $assignment = ShiftAssignment::create([
                    'shift_slot_id' => $slot->id,
                    'employee_id' => $employee->id,
                    'work_date' => $date,
                    'start_time' => '08:00:00',
                    'end_time' => '17:00:00',
                    'status' => 'completed',
                    'booked_at' => now(),
                ]);
                $attendance = Attendance::create([
                    'shift_assignment_id' => $assignment->id,
                    'employee_id' => $employee->id,
                    'shift_slot_id' => $slot->id,
                    'work_date' => $date,
                    'check_in_at' => $date.' 08:00:00',
                    'check_out_at' => $date.' 17:00:00',
                    'status' => 'checked_out',
                ]);
                $attendanceIds[] = $attendance->id;
            }
        }

        return [$attendanceIds, $bca, $nonBca];
    }

    public function test_fee_is_deducted_once_per_worker_per_payment_transaction_and_shown_in_reports(): void
    {
        [$attendanceIds, $bca, $nonBca] = $this->seedAttendances('2026-12-10');
        $hrd = $this->makeUser(UserRole::ADMIN, 'hrd.fee@example.test');
        $finance = $this->makeUser(UserRole::FINANCE, 'finance.fee@example.test');

        $batch = app(PayrollService::class)->submitToPayrollBatch($attendanceIds, $hrd->id, '2026-12-10', '2026-12-11');

        $this->assertSame(2500, $batch->transfer_fee_total, 'Non-BCA fee must be charged once per worker per batch, not per workday');
        $breakdown = $batch->worker_payment_breakdown;
        $this->assertSame(0, $breakdown[(string) $bca->id]['fee']);
        $this->assertSame(2500, $breakdown[(string) $nonBca->id]['fee']);
        $this->assertSame(300000, $breakdown[(string) $bca->id]['gross']);
        $this->assertSame(300000, $breakdown[(string) $nonBca->id]['gross']);
        $this->assertSame(297500, $breakdown[(string) $nonBca->id]['net']);
        $this->assertSame(4, $batch->payrolls()->count());

        // Finance payment report shows THP bruto, biaya, bersih
        $this->actingAs($finance)
            ->get(route('finance.batches.show', $batch))
            ->assertOk()
            ->assertSee('THP Bruto')
            ->assertSee('Biaya Administrasi Transfer')
            ->assertSee('THP Bersih')
            ->assertSee('2.500');

        // Worker dashboard shows fee once across 2 daily slips
        $this->actingAs(User::find($nonBca->user_id))
            ->get(route('worker.earnings.index'))
            ->assertOk()
            ->assertSee('THP Bruto')
            ->assertSee('Biaya Administrasi Transfer')
            ->assertSee('THP Bersih')
            ->assertSee('297.500');

        $this->actingAs(User::find($bca->user_id))
            ->get(route('worker.earnings.index'))
            ->assertOk()
            ->assertSee('300.000');
    }

    public function test_super_admin_can_change_fee_without_code_change_and_snapshots_remain_intact(): void
    {
        [$firstIds] = $this->seedAttendances('2026-12-10');
        $hrd = $this->makeUser(UserRole::ADMIN, 'hrd.config@example.test');
        $super = $this->makeUser(UserRole::SUPER_ADMIN, 'super.config@example.test');
        $firstBatch = app(PayrollService::class)->submitToPayrollBatch($firstIds, $hrd->id, '2026-12-10', '2026-12-11');

        // Admin cannot change fee
        $this->actingAs($hrd)
            ->post(route('settings.transfer-fee.update'), ['bca_fee' => 0, 'non_bca_fee' => 9999])
            ->assertForbidden();

        $this->actingAs($super)
            ->post(route('settings.transfer-fee.update'), ['bca_fee' => 0, 'non_bca_fee' => 4000])
            ->assertSessionHas('success');

        $this->assertSame(['bca' => 0, 'non_bca' => 4000], app(TransferFeeService::class)->config());
        $this->assertSame(2500, $firstBatch->fresh()->transfer_fee_total, 'Existing submitted batch snapshot must not change');

        [$secondIds] = $this->seedAttendances('2026-12-14');
        $secondBatch = app(PayrollService::class)->submitToPayrollBatch($secondIds, $hrd->id, '2026-12-14', '2026-12-15');
        $this->assertSame(4000, $secondBatch->transfer_fee_total);
    }

    public function test_app_setting_cache_stores_scalar_value_not_eloquent_object(): void
    {
        config(['cache.serializable_classes' => false]);
        \Illuminate\Support\Facades\Cache::flush();

        $super = $this->makeUser(UserRole::SUPER_ADMIN, 'super.cache@example.test');
        \App\Models\AppSetting::setValue('transfer_fee', ['bca' => 0, 'non_bca' => 2500], $super->id);

        // First request caches and second reads from cache; no __PHP_Incomplete_Class allowed
        $this->actingAs($super)->get(route('settings.index'))->assertOk();
        $this->actingAs($super)->get(route('settings.index'))->assertOk()->assertSee('Biaya Administrasi Transfer');

        $this->assertSame(['bca' => 0, 'non_bca' => 2500], \App\Models\AppSetting::value('transfer_fee'));
        $this->assertIsString(\Illuminate\Support\Facades\Cache::get('app_setting:transfer_fee'));
    }

    public function test_worker_cannot_access_other_worker_or_admin_routes(): void
    {
        [, $bca, $nonBca] = $this->seedAttendances('2026-12-10');
        $worker = User::find($bca->user_id);
        $batch = PayrollBatch::create([
            'batch_code' => 'PB-TEST-0001',
            'period_start' => '2026-12-10',
            'period_end' => '2026-12-11',
            'status' => 'submitted',
            'total_workers' => 2,
            'total_amount' => 600000,
        ]);

        $this->actingAs($worker)
            ->get(route('finance.batches.show', $batch))
            ->assertForbidden();
        $this->actingAs($worker)
            ->get(route('settings.index'))
            ->assertForbidden();
        $this->actingAs($worker)
            ->get(route('worker.earnings.index'))
            ->assertOk()
            ->assertDontSee('Pekerja '.$nonBca->employee_code);

        $this->assertNotSame($bca->id, $nonBca->id);
    }
}
