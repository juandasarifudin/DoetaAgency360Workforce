<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Mail\TemporaryPasswordMail;
use App\Models\PayrollBatch;
use App\Models\PicDivision;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    private function superAdmin(): User
    {
        return User::create([
            'name' => 'Super Admin',
            'email' => 'super.um@example.test',
            'password' => 'password123',
            'role' => UserRole::SUPER_ADMIN->value,
            'is_active' => true,
        ]);
    }

    private function makeUser(UserRole $role, string $email, ?PicDivision $division = null): User
    {
        return User::create([
            'name' => $role->label().' '.$email,
            'email' => $email,
            'password' => 'password123',
            'role' => $role->value,
            'is_active' => true,
            'pic_division_id' => $division?->id,
        ]);
    }

    /**
     * @return array<string, string>
     */
    private function payload(UserRole $role, string $email, ?PicDivision $division = null): array
    {
        return array_filter([
            'name' => 'User '.$role->label(),
            'role' => $role->value,
            'email' => $email,
            'pic_division_id' => $division?->id,
        ], static fn ($v) => $v !== null);
    }

    public function test_super_admin_creates_admin_finance_hrd_and_pic_with_emailed_temporary_password(): void
    {
        Mail::fake();
        $super = $this->superAdmin();
        $division = PicDivision::create(['name' => 'Housekeeping']);

        foreach ([UserRole::ADMIN, UserRole::FINANCE, UserRole::HRD, UserRole::PIC] as $role) {
            $email = strtolower($role->value).'.new@example.test';
            $response = $this->actingAs($super)
                ->post(route('users.store'), $this->payload($role, $email, $role === UserRole::PIC ? $division : null))
                ->assertRedirect(route('users.index'));

            $plain = session('temporary_password');
            $this->assertIsString($plain);
            $this->assertGreaterThanOrEqual(10, strlen($plain));

            $user = User::query()->where('email', $email)->firstOrFail();
            $this->assertTrue($user->is_active);
            $this->assertTrue($user->must_change_password);
            $this->assertSame($role, $user->role);
            $this->assertTrue(Hash::check($plain, $user->password));
            $this->assertNotSame($plain, $user->getRawOriginal('password'));
            $this->assertNotNull($user->temporary_password_sent_at);
            $this->assertSame($role === UserRole::PIC ? $division->id : null, $user->pic_division_id);

            Mail::assertSent(TemporaryPasswordMail::class, function (TemporaryPasswordMail $mail) use ($user, $plain) {
                return $mail->hasTo($user->email) && $mail->plainPassword === $plain;
            });

            // Shown once on the redirect target, then gone on the next request
            $this->actingAs($super)->get(route('users.index'))
                ->assertOk()
                ->assertSee($plain)
                ->assertSee($email);
            $this->actingAs($super)->get(route('users.index'))
                ->assertOk()
                ->assertDontSee($plain);
        }

        $this->assertSame(4, Mail::sent(TemporaryPasswordMail::class)->count());
        $this->assertDatabaseCount('users', 5); // super admin + 4 created
    }

    public function test_create_validation_requires_name_role_email_and_pic_division(): void
    {
        $super = $this->superAdmin();
        $division = PicDivision::create(['name' => 'Front Office']);

        $this->actingAs($super)->post(route('users.store'), [
            'role' => UserRole::PIC->value,
            'email' => 'pic.missing@example.test',
        ])->assertSessionHasErrors(['name', 'pic_division_id']);

        $this->actingAs($super)->get(route('users.create'))
            ->assertOk()
            ->assertSee('Nama Divisi (khusus PIC)')
            ->assertSee('Front Office');

        $this->actingAs($super)->post(route('users.store'), [
            'name' => 'Duplicate Email',
            'role' => UserRole::HRD->value,
            'email' => 'super.um@example.test',
        ])->assertSessionHasErrors(['email']);

        $this->actingAs($super)->post(route('users.store'), [
            'name' => 'Bad Role',
            'role' => UserRole::SUPER_ADMIN->value,
            'email' => 'bad.role@example.test',
        ])->assertSessionHasErrors(['role']);
    }

    public function test_temporary_password_forces_change_at_login(): void
    {
        $super = $this->superAdmin();
        $this->actingAs($super)->post(route('users.store'), $this->payload(UserRole::HRD, 'hrd.temp@example.test'));
        $temp = session('temporary_password');
        $this->assertIsString($temp);

        $hrd = User::query()->where('email', 'hrd.temp@example.test')->firstOrFail();
        auth()->logout();
        $this->post(route('login.attempt'), ['login_id' => $hrd->login_id, 'password' => 'wrongpassword'])
            ->assertSessionHasErrors('login_id');

        $this->post(route('login.attempt'), ['login_id' => $hrd->login_id, 'password' => $temp])
            ->assertRedirect(route('password.change'));

        $this->get(route('dashboard'))->assertRedirect(route('password.change'));
        $this->get(route('attendance-review.index'))->assertRedirect(route('password.change'));
        $this->get(route('password.change'))->assertOk();

        $this->post(route('password.change.update'), [
            'current_password' => $temp,
            'password' => 'newsecure123',
            'password_confirmation' => 'newsecure123',
        ])->assertRedirect(route('dashboard'));

        $user = User::query()->where('email', 'hrd.temp@example.test')->firstOrFail();
        $this->assertFalse($user->must_change_password);
        $this->assertNull($user->temporary_password_sent_at);
        $this->assertTrue(Hash::check('newsecure123', $user->password));
        $this->get(route('dashboard'))->assertOk();

        auth()->logout();
        $this->post(route('login.attempt'), ['login_id' => $hrd->login_id, 'password' => $temp])
            ->assertSessionHasErrors('login_id');
        $this->post(route('login.attempt'), ['login_id' => $hrd->login_id, 'password' => 'newsecure123'])
            ->assertRedirect(route('dashboard'));
    }

    public function test_super_admin_resets_forgotten_password_and_emails_new_temporary_password(): void
    {
        Mail::fake();
        $super = $this->superAdmin();
        $this->actingAs($super)->post(route('users.store'), $this->payload(UserRole::FINANCE, 'finance.forgot@example.test'));
        $first = session('temporary_password');
        $user = User::query()->where('email', 'finance.forgot@example.test')->firstOrFail();

        $this->actingAs($super)
            ->post(route('users.reset-password', $user))
            ->assertRedirect(route('users.index'));
        $second = session('temporary_password');

        $this->assertNotSame($first, $second);
        $this->assertTrue(Hash::check($second, $user->fresh()->password));
        $this->assertFalse(Hash::check($first, $user->fresh()->password));
        $this->assertTrue($user->fresh()->must_change_password);
        Mail::assertSent(TemporaryPasswordMail::class, fn (TemporaryPasswordMail $mail) => $mail->plainPassword === $second);

        auth()->logout();
        $this->post(route('login.attempt'), ['login_id' => $user->login_id, 'password' => $first])
            ->assertSessionHasErrors('login_id');
        $this->post(route('login.attempt'), ['login_id' => $user->login_id, 'password' => $second])
            ->assertRedirect(route('password.change'));
    }

    public function test_pic_division_parameter_can_be_added_removed_and_reassigned(): void
    {
        $super = $this->superAdmin();
        $this->actingAs($super)->post(route('pic-divisions.store'), ['name' => 'Housekeeping'])->assertSessionHas('success');
        $this->actingAs($super)->post(route('pic-divisions.store'), ['name' => 'Housekeeping'])->assertSessionHasErrors('name');
        $this->actingAs($super)->post(route('pic-divisions.store'), ['name' => 'Front Office'])->assertSessionHas('success');

        $first = PicDivision::query()->where('name', 'Housekeeping')->firstOrFail();
        $second = PicDivision::query()->where('name', 'Front Office')->firstOrFail();

        $this->actingAs($super)->post(route('users.store'), $this->payload(UserRole::PIC, 'pic.div@example.test', $first));
        $pic = User::query()->where('email', 'pic.div@example.test')->firstOrFail();
        $this->assertSame($first->id, $pic->pic_division_id);

        $this->actingAs($super)->delete(route('pic-divisions.destroy', $first))->assertSessionHas('success');
        $this->assertDatabaseMissing('pic_divisions', ['id' => $first->id]);
        $this->assertNull($pic->fresh()->pic_division_id);

        $this->actingAs($super)->patch(route('users.update-division', $pic), ['pic_division_id' => $second->id])
            ->assertSessionHas('success');
        $this->assertSame($second->id, $pic->fresh()->pic_division_id);

        $admin = $this->makeUser(UserRole::ADMIN, 'admin.div@example.test');
        $this->actingAs($admin)->post(route('pic-divisions.store'), ['name' => 'Illegal'])->assertForbidden();
        $this->actingAs($admin)->delete(route('pic-divisions.destroy', $second))->assertForbidden();
    }

    public function test_backend_rbac_separates_agency_admin_borobudur_hrd_finance_and_pic(): void
    {
        $super = $this->superAdmin();
        $admin = $this->makeUser(UserRole::ADMIN, 'admin.rbac@example.test');
        $hrd = $this->makeUser(UserRole::HRD, 'hrd.rbac@example.test');
        $finance = $this->makeUser(UserRole::FINANCE, 'finance.rbac@example.test');
        $pic = $this->makeUser(UserRole::PIC, 'pic.rbac@example.test');
        $worker = $this->makeUser(UserRole::WORKER, 'worker.rbac@example.test');

        $batch = PayrollBatch::create([
            'batch_code' => 'PB-RBAC-0001',
            'period_start' => '2026-12-10',
            'period_end' => '2026-12-11',
            'status' => 'submitted',
            'total_workers' => 1,
            'total_amount' => 150000,
        ]);

        foreach ([$admin, $hrd, $finance, $pic, $worker] as $user) {
            $this->actingAs($user)->get(route('users.index'))->assertForbidden();
            $this->actingAs($user)->get(route('pic-divisions.index'))->assertForbidden();
            $this->actingAs($user)->post(route('users.reset-password', $admin))->assertForbidden();
            $this->actingAs($user)->get(route('settings.index'))->assertForbidden();
        }

        // HRD (Internal Borobudur): attendance review & submit, PIC view read-only, no agency/user/finance config
        $this->actingAs($hrd)->get(route('attendance-review.index'))->assertOk();
        $this->actingAs($hrd)->get(route('pic.attendance.index'))
            ->assertOk()
            ->assertSee('Mode baca saja')
            ->assertDontSee('Generate / Refresh QR');
        $this->actingAs($hrd)->post(route('pic.attendance.token'), ['location_id' => 1, 'work_date' => now()->toDateString()])->assertForbidden();
        $this->actingAs($hrd)->get(route('finance.batches.index'))->assertForbidden();

        // PIC: attendance capture, not HRD review/submit
        $this->actingAs($pic)->get(route('pic.attendance.index'))->assertOk()->assertSee('Generate / Refresh QR');
        $this->actingAs($pic)->get(route('attendance-review.index'))->assertForbidden();
        $this->actingAs($pic)->get(route('users.index'))->assertForbidden();

        // Admin (Agency): no PIC QR/checkout operations
        $this->actingAs($admin)->post(route('pic.attendance.token'), ['location_id' => 1, 'work_date' => now()->toDateString()])->assertForbidden();

        // Admin (Agency): registrations, publish/revise roster, view all pending payment totals (read-only)
        $this->actingAs($admin)->get(route('registration.verifications.index'))->assertOk();
        $this->actingAs($admin)->get(route('finance.batches.index'))
            ->assertOk()
            ->assertSee('Pending Payment')
            ->assertSee('150.000');
        $this->actingAs($admin)->post(route('finance.batches.mark-paid', $batch))->assertForbidden();
        $this->actingAs($admin)->post(route('finance.batches.reject', $batch), ['reason' => 'test'])->assertForbidden();

        // Finance: marks paid / rejects
        $this->actingAs($finance)->post(route('finance.batches.mark-paid', $batch))->assertSessionHas('success');
        $this->assertSame('paid', $batch->fresh()->status);
        $this->actingAs($super)->get(route('users.index'))->assertOk();
    }
}
