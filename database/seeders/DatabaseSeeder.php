<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Division;
use App\Models\Employee;
use App\Models\Location;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $users = [
            ['name' => 'Super Admin', 'email' => 'superadmin@workforce360.test', 'role' => UserRole::SUPER_ADMIN],
            ['name' => 'Admin Operasional', 'email' => 'admin@workforce360.test', 'role' => UserRole::ADMIN],
            ['name' => 'Recruitment', 'email' => 'recruitment@workforce360.test', 'role' => UserRole::RECRUITMENT],
            ['name' => 'PIC Borobudur', 'email' => 'pic@workforce360.test', 'role' => UserRole::PIC],
            ['name' => 'Finance', 'email' => 'finance@workforce360.test', 'role' => UserRole::FINANCE],
            ['name' => 'Worker Contoh', 'email' => 'worker@workforce360.test', 'role' => UserRole::WORKER],
        ];

        foreach ($users as $user) {
            $created = User::query()->updateOrCreate(
                ['email' => $user['email']],
                [
                    'name' => $user['name'],
                    'password' => Hash::make('password'),
                    'role' => $user['role'],
                    'is_active' => true,
                    'email_verified_at' => now(),
                ]
            );

            if ($user['role'] === UserRole::WORKER) {
                Employee::query()->updateOrCreate(
                    ['employee_code' => 'JDA-0001'],
                    [
                        'full_name' => $created->name,
                        'status' => 'active',
                        'user_id' => $created->id,
                        'created_by' => 1,
                        'updated_by' => 1,
                    ]
                );
            }
        }

        $location = Location::query()->updateOrCreate(
            ['name' => 'Hotel Borobudur Jakarta'],
            [
                'address' => 'Jakarta',
                'geofence_radius_m' => 100,
                'is_active' => true,
            ]
        );

        foreach (['Banquet', 'Kitchen', 'Housekeeping', 'Steward'] as $name) {
            Division::query()->updateOrCreate(
                ['location_id' => $location->id, 'name' => $name],
                ['is_active' => true]
            );
        }
    }
}