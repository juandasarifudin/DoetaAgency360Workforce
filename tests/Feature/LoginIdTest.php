<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Mail\TemporaryPasswordMail;
use App\Mail\WorkerApprovedMail;
use App\Models\Employee;
use App\Models\PicDivision;
use App\Models\User;
use App\Services\EmployeeRegistrationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class LoginIdTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('ktp_private');
    }

    private function makeUser(UserRole $role, string $email, ?string $loginId = null): User
    {
        return User::create([
            'login_id' => $loginId,
            'name' => $role->label().' '.$email,
            'email' => $email,
            'password' => Hash::make('password123'),
            'role' => $role->value,
            'is_active' => true,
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
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ], $overrides);
    }

    public function test_login_uses_id_not_email_for_every_role(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('ID Login')
            ->assertSee('name="login_id"', false)
            ->assertDontSee('name="email"', false);

        $super = $this->makeUser(UserRole::SUPER_ADMIN, 'super@example.test');
        $this->assertSame('SA-0001', $super->login_id);

        $others = [
            $this->makeUser(UserRole::ADMIN, 'admin@example.test'),
            $this->makeUser(UserRole::FINANCE, 'finance@example.test'),
            $this->makeUser(UserRole::HRD, 'hrd@example.test'),
            $this->makeUser(UserRole::PIC, 'pic@example.test'),
            $this->makeUser(UserRole::WORKER, 'worker@example.test'),
        ];

        $this->assertSame('ADM-0001', $others[0]->login_id);
        $this->assertSame('FIN-0001', $others[1]->login_id);
        $this->assertSame('HRD-0001', $others[2]->login_id);
        $this->assertSame('PIC-0001', $others[3]->login_id);
        $this->assertSame('JDA-0001', $others[4]->login_id);
        $this->assertCount(6, array_unique(array_merge([$super->login_id], collect($others)->pluck('login_id')->all())));

        // Email is no longer a valid credential
        $this->post(route('login.attempt'), ['login_id' => $super->email, 'password' => 'password123'])
            ->assertSessionHasErrors('login_id');
        $this->assertGuest();

        // Login ID works case-insensitively and with surrounding spaces
        foreach (array_merge([$super], $others) as $user) {
            auth()->logout();
            $this->post(route('login.attempt'), [
                'login_id' => '  '.strtolower($user->login_id).'  ',
                'password' => 'password123',
            ])->assertRedirect(route('dashboard'));
            $this->assertAuthenticatedAs($user);
            $this->assertSame($user->login_id, auth()->user()->getAuthIdentifier());
        }
    }

    public function test_temporary_password_email_contains_login_id_and_login_instructions(): void
    {
        Mail::fake();
        $super = $this->makeUser(UserRole::SUPER_ADMIN, 'super@example.test');
        $division = PicDivision::create(['name' => 'Housekeeping']);

        $this->actingAs($super)->post(route('users.store'), [
            'name' => 'PIC Test',
            'role' => 'pic',
            'email' => 'pic.new@example.test',
            'pic_division_id' => $division->id,
        ])->assertRedirect(route('users.index'));

        $pic = User::query()->where('email', 'pic.new@example.test')->firstOrFail();
        $this->assertSame('PIC-0001', $pic->login_id);
        $plain = session('temporary_password');

        Mail::assertSent(TemporaryPasswordMail::class, function (TemporaryPasswordMail $mail) use ($pic, $plain) {
            $html = $mail->render();
            return $mail->hasTo($pic->email)
                && $mail->user->login_id === 'PIC-0001'
                && str_contains($html, 'PIC-0001')
                && str_contains($html, $plain)
                && str_contains($html, 'bukan email');
        });

        $this->actingAs($super)->get(route('users.index'))
            ->assertSee('ID Login')
            ->assertSee('PIC-0001');
    }

    public function test_worker_receives_login_id_email_after_admin_approval_and_can_login_with_id(): void
    {
        Mail::fake();
        $admin = $this->makeUser(UserRole::ADMIN, 'admin@example.test');
        $employee = app(EmployeeRegistrationService::class)->createSelfRegistered(
            $this->registrationData(),
            UploadedFile::fake()->image('ktp.jpg')
        );

        $this->assertSame($employee->employee_code, $employee->user->login_id);
        $this->assertMatchesRegularExpression('/^JDA-\d{4,}$/', $employee->user->login_id);

        // Pending worker is inactive and cannot log in yet
        $this->post(route('login.attempt'), [
            'login_id' => $employee->employee_code,
            'password' => 'password123',
        ])->assertSessionHasErrors('login_id');
        Mail::assertNotSent(WorkerApprovedMail::class);

        $this->actingAs($admin)->post(route('registration.verifications.approve', $employee), [
            'ktp_name_match' => '1',
            'ktp_address_match' => '1',
            'ktp_account_holder_match' => '1',
        ])->assertSessionHas('success');

        Mail::assertSent(WorkerApprovedMail::class, function (WorkerApprovedMail $mail) use ($employee) {
            $html = $mail->render();
            return $mail->hasTo($employee->email)
                && $mail->employee->employee_code === $employee->employee_code
                && str_contains($html, $employee->employee_code)
                && str_contains($html, 'ID Login')
                && str_contains($html, 'bukan email');
        });

        auth()->logout();
        $this->post(route('login.attempt'), [
            'login_id' => $employee->employee_code,
            'password' => 'password123',
        ])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($employee->user->fresh());
    }

    public function test_manual_registration_immediately_approves_and_emails_worker_login_id(): void
    {
        Mail::fake();
        $admin = $this->makeUser(UserRole::ADMIN, 'admin@example.test');

        $this->actingAs($admin)
            ->post(route('registration.manual.store'), $this->registrationData(['email' => 'manual.worker@example.test']))
            ->assertSessionHas('success');

        $employee = Employee::query()->where('email', 'manual.worker@example.test')->firstOrFail();
        $this->assertSame('approved', $employee->registration_status);
        $this->assertSame($employee->employee_code, $employee->user->login_id);

        Mail::assertSent(WorkerApprovedMail::class, function (WorkerApprovedMail $mail) use ($employee) {
            return $mail->hasTo($employee->email)
                && str_contains($mail->render(), $employee->employee_code)
                && $mail->manual === true;
        });

        auth()->logout();
        $this->post(route('login.attempt'), [
            'login_id' => $employee->employee_code,
            'password' => 'password123',
        ])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($employee->user->fresh());
    }
}
