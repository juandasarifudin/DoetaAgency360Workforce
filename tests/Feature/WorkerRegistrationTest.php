<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Employee;
use App\Models\User;
use App\Services\EmployeeRegistrationService;
use App\Services\RegistrationTokenService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class WorkerRegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('ktp_private');
        Storage::fake('local');
    }

    private function makeUser(UserRole $role, string $email, bool $tokenPermission = false): User
    {
        return User::create([
            'name' => ucfirst($role->value),
            'email' => $email,
            'password' => Hash::make('password'),
            'role' => $role->value,
            'is_active' => true,
            'can_manage_registration_token' => $tokenPermission,
        ]);
    }

    private function registrationData(array $overrides = []): array
    {
        return array_merge([
            'full_name' => 'Budi Santoso',
            'bank_name' => 'BCA',
            'bank_account_no' => '1234567890',
            'bank_account_name' => 'Budi Santoso',
            'whatsapp' => '081234567890',
            'email' => 'budi.worker@example.test',
            'address_ktp' => 'Jl. Merdeka No. 12, Jakarta Pusat',
            'emergency_contact_name' => 'Siti Santoso',
            'emergency_contact_phone' => '081298765432',
            'education' => 'SMA / SMK',
            'first_work_date' => null,
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ], $overrides);
    }

    public function test_token_gate_hides_token_and_blocks_repeated_failures(): void
    {
        $tokens = app(RegistrationTokenService::class);
        $plain = $tokens->revealPlain($tokens->active());

        $this->assertMatchesRegularExpression('/^\d{6}$/', $plain);
        $this->assertSame(1, \App\Models\RegistrationToken::count());

        $guestPage = $this->get('/register')->assertOk()->getContent();
        $this->assertStringNotContainsString($plain, $guestPage);
        $this->get('/register/form')->assertRedirect(route('register.token'));
        $this->post('/register', $this->registrationData())->assertRedirect(route('register.token'));

        // Rate limit + attempt block: 5 consecutive wrong tokens trigger temporary block
        for ($i = 0; $i < 5; $i++) {
            $this->post('/register/verify-token', ['access_token' => '000000' === $plain ? '111111' : '000000'])
                ->assertSessionHasErrors('access_token');
        }

        $this->post('/register/verify-token', ['access_token' => $plain])
            ->assertSessionHasErrors('access_token');
        $this->assertTrue($tokens->isBlocked());
        $tokens->resetFailures();

        // Correct token unlocks form without ever leaking the token in HTML
        $this->post('/register/verify-token', ['access_token' => $plain])
            ->assertRedirect(route('register.form'));
        $formHtml = $this->get('/register/form')->assertOk()->getContent();
        $this->assertStringNotContainsString($plain, $formHtml);
        $this->assertStringContainsString('Informasi: Rekening bank selain BCA akan dikenakan biaya administrasi transfer sebesar Rp2.500 per transaksi gajian. Biaya tersebut dipotong dari THP pekerja.', $formHtml);
    }

    public function test_daily_token_rotation_overwrites_single_active_row_at_midnight_wib(): void
    {
        $tokens = app(RegistrationTokenService::class);
        $old = $tokens->active();
        $oldPlain = $tokens->revealPlain($old);
        $expectedExpiry = Carbon::now(RegistrationTokenService::TIMEZONE)->addDay()->startOfDay();

        $this->assertTrue($old->expires_at->equalTo($expectedExpiry->utc()));
        $this->assertSame(1, \App\Models\RegistrationToken::count());

        // Simulate expiry at next 00:00 WIB
        $old->update(['expires_at' => now()->subMinute()]);
        $new = $tokens->active();
        $newPlain = $tokens->revealPlain($new);

        $this->assertSame(1, \App\Models\RegistrationToken::count(), 'No daily token history may be kept');
        $this->assertFalse($tokens->verify($oldPlain));
        $this->assertTrue($tokens->verify($newPlain));
    }

    public function test_self_registration_creates_pending_employee_and_private_ktp(): void
    {
        $tokens = app(RegistrationTokenService::class);
        $plain = $tokens->revealPlain($tokens->active());

        $this->post('/register/verify-token', ['access_token' => $plain])
            ->assertRedirect(route('register.form'));

        $data = $this->registrationData();
        $data['ktp'] = UploadedFile::fake()->image('ktp.jpg');

        $this->post('/register', $data)->assertRedirect(route('login'));

        $employee = Employee::query()->where('email', $data['email'])->firstOrFail();
        $this->assertSame('pending', $employee->registration_status);
        $this->assertSame('inactive', $employee->status);
        $this->assertMatchesRegularExpression('/^JDA-\d{4,}$/', $employee->employee_code);
        $this->assertNotNull($employee->ktp_path);
        $this->assertTrue(Storage::disk('ktp_private')->exists($employee->ktp_path));
        $this->assertFalse(config('filesystems.disks.ktp_private.serve'));
        $this->assertFalse(config('filesystems.disks.local.serve'));
        $this->assertNull($employee->ktp_verified_at);
        $this->assertNotNull($employee->user);
        $this->assertFalse($employee->user->is_active);
        $this->assertSame(UserRole::WORKER, $employee->user->role);
        $this->assertDatabaseCount('employees', 1);
    }

    public function test_admin_verification_approves_matches_ktp_and_permanently_deletes_file(): void
    {
        $admin = $this->makeUser(UserRole::ADMIN, 'admin.reg@example.test');
        $employee = app(EmployeeRegistrationService::class)->createSelfRegistered(
            $this->registrationData(),
            UploadedFile::fake()->image('ktp.jpg')
        );
        $path = $employee->ktp_path;

        $this->actingAs($this->makeUser(UserRole::FINANCE, 'finance.reg@example.test'))
            ->get(route('registration.verifications.index'))
            ->assertForbidden();
        $this->actingAs($this->makeUser(UserRole::WORKER, 'worker.reg@example.test'))
            ->get(route('registration.verifications.ktp', $employee))
            ->assertForbidden();

        $ktpResponse = $this->actingAs($admin)
            ->get(route('registration.verifications.ktp', $employee))
            ->assertOk();
        $this->assertStringContainsString('no-store', (string) $ktpResponse->headers->get('Cache-Control'));

        $this->actingAs($admin)
            ->post(route('registration.verifications.approve', $employee), [])
            ->assertSessionHasErrors(['ktp_name_match', 'ktp_address_match', 'ktp_account_holder_match']);

        $this->actingAs($admin)
            ->post(route('registration.verifications.approve', $employee), [
                'ktp_name_match' => '1',
                'ktp_address_match' => '1',
                'ktp_account_holder_match' => '1',
            ])
            ->assertSessionHas('success');

        $employee->refresh();
        $this->assertSame('approved', $employee->registration_status);
        $this->assertSame('active', $employee->status);
        $this->assertNull($employee->ktp_path);
        $this->assertNotNull($employee->ktp_deleted_at);
        $this->assertSame($admin->id, $employee->ktp_verified_by);
        $this->assertNotNull($employee->ktp_verified_at);
        $this->assertSame($admin->id, $employee->registration_decision_by);
        $this->assertFalse(Storage::disk('ktp_private')->exists($path));
        $this->assertTrue($employee->user->fresh()->is_active);

        // Retry is safe
        $this->actingAs($admin)
            ->post(route('registration.verifications.approve', $employee), [
                'ktp_name_match' => '1',
                'ktp_address_match' => '1',
                'ktp_account_holder_match' => '1',
            ])
            ->assertSessionHas('success');
    }

    public function test_final_rejection_deletes_ktp_and_keeps_account_inactive(): void
    {
        $admin = $this->makeUser(UserRole::ADMIN, 'admin.reject@example.test');
        $employee = app(EmployeeRegistrationService::class)->createSelfRegistered(
            $this->registrationData(['email' => 'reject.worker@example.test']),
            UploadedFile::fake()->image('ktp.png')
        );
        $path = $employee->ktp_path;

        $this->actingAs($admin)
            ->post(route('registration.verifications.reject', $employee), ['reason' => 'Data KTP tidak cocok'])
            ->assertSessionHas('success');

        $employee->refresh();
        $this->assertSame('rejected', $employee->registration_status);
        $this->assertSame('inactive', $employee->status);
        $this->assertSame('Data KTP tidak cocok', $employee->registration_rejection_reason);
        $this->assertNull($employee->ktp_path);
        $this->assertNotNull($employee->ktp_deleted_at);
        $this->assertSame($admin->id, $employee->ktp_verified_by);
        $this->assertNotNull($employee->ktp_verified_at);
        $this->assertFalse(Storage::disk('ktp_private')->exists($path));
        $this->assertFalse($employee->user->fresh()->is_active);
    }

    public function test_admin_manual_registration_is_immediately_approved_with_unique_codes(): void
    {
        $admin = $this->makeUser(UserRole::ADMIN, 'admin.manual@example.test');
        $data = $this->registrationData(['email' => 'manual.worker@example.test']);
        unset($data['first_work_date']);

        $this->actingAs($admin)
            ->get(route('registration.manual.create'))
            ->assertOk()
            ->assertSee('Informasi: Rekening bank selain BCA akan dikenakan biaya administrasi transfer sebesar Rp2.500 per transaksi gajian. Biaya tersebut dipotong dari THP pekerja.', false);

        $this->actingAs($admin)->post(route('registration.manual.store'), $data)->assertSessionHas('success');
        $this->actingAs($admin)->post(route('registration.manual.store'), $this->registrationData([
            'email' => 'manual.worker2@example.test',
            'bank_name' => 'Mandiri',
        ]))->assertSessionHas('success');

        $employees = Employee::query()->orderBy('id')->get();
        $this->assertCount(2, $employees);
        $this->assertTrue($employees->every(fn (Employee $e) => $e->registration_status === 'approved' && $e->status === 'active'));
        $this->assertNotSame($employees[0]->employee_code, $employees[1]->employee_code);
        $this->assertNull($employees[0]->ktp_path);
        $this->assertNull($employees[0]->ktp_verified_at);
        $this->assertTrue($employees[0]->user->is_active);
    }

    public function test_token_view_and_rotation_enforce_permission(): void
    {
        $superAdmin = $this->makeUser(UserRole::SUPER_ADMIN, 'super.token@example.test');
        $admin = $this->makeUser(UserRole::ADMIN, 'admin.token@example.test');
        $tokens = app(RegistrationTokenService::class);
        $oldPlain = $tokens->revealPlain($tokens->active());

        $this->actingAs($admin)->get(route('registration.token.index'))->assertForbidden();
        $this->actingAs($admin)->post(route('registration.token.rotate'))->assertForbidden();

        $tokenPage = $this->actingAs($superAdmin)
            ->get(route('registration.token.index'))
            ->assertOk()
            ->assertSee($oldPlain);
        $this->assertStringContainsString('no-store', (string) $tokenPage->headers->get('Cache-Control'));

        $this->actingAs($superAdmin)
            ->post(route('settings.token-permission.update', $admin), ['can_manage_registration_token' => '1'])
            ->assertSessionHas('success');

        $admin = $admin->fresh();
        $this->assertTrue($admin->canManageRegistrationToken());
        $this->actingAs($admin)->get(route('registration.token.index'))->assertOk()->assertSee($oldPlain);

        $this->actingAs($admin)->post(route('registration.token.rotate'))->assertSessionHas('success');
        $this->assertFalse($tokens->verify($oldPlain));
        $this->assertSame(1, \App\Models\RegistrationToken::count());
    }
}
