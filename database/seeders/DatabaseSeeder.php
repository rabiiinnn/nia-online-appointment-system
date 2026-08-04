<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // ── 1. Create Permissions ────────────────────────────────
        $permissions = [
            // Appointments
            'view appointments',
            'create appointments',
            'edit appointments',
            'delete appointments',
            'confirm appointments',
            'cancel appointments',
            'mark complete appointments',
            'mark no-show appointments',

            // Departments
            'view departments',
            'create departments',
            'edit departments',
            'delete departments',

            // Staff / Users
            'view users',
            'create users',
            'edit users',
            'delete users',

            // Reports
            'view reports',
            'export reports',

            // Governance
            'view audit logs',

            // Staff availability
            'manage own availability',
            'manage all availability',

            // Settings
            'manage settings',
        ];

        foreach ($permissions as $perm) {
            Permission::firstOrCreate(['name' => $perm, 'guard_name' => 'web']);
        }

        // ── 2. Create Roles & Assign Permissions ─────────────────

        // Admin: everything
        $admin = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        $admin->syncPermissions(Permission::all());

        // Department Admin: manage appointments and employees for their own department
        $departmentAdmin = Role::firstOrCreate(['name' => 'department_admin', 'guard_name' => 'web']);
        $departmentAdmin->syncPermissions([
            'view appointments',
            'edit appointments',
            'confirm appointments',
            'cancel appointments',
            'mark complete appointments',
            'mark no-show appointments',
            'view users',
            'view reports',
        ]);

        // Receptionist: appointment desk operations only
        $receptionist = Role::firstOrCreate(['name' => 'receptionist', 'guard_name' => 'web']);
        $receptionist->syncPermissions([
            'view appointments',
            'create appointments',
            'edit appointments',
            'confirm appointments',
            'cancel appointments',
            'mark complete appointments',
            'mark no-show appointments',
        ]);

        // Secretary: coordinates only the officers explicitly assigned by an admin.
        $secretary = Role::firstOrCreate(['name' => 'secretary', 'guard_name' => 'web']);
        $secretary->syncPermissions([
            'view appointments',
            'create appointments',
            'edit appointments',
            'mark complete appointments',
            'mark no-show appointments',
        ]);

        // Staff: view own appointments + manage own availability
        $staff = Role::firstOrCreate(['name' => 'staff', 'guard_name' => 'web']);
        $staff->syncPermissions([
            'view appointments',
            'manage own availability',
        ]);

        // ── 3. Create Departments ────────────────────────────────
        $departments = [
            [
                'name' => 'Insurance Licensing',
                'code' => 'LIC',
                'description' => 'Handles insurance company licensing and renewals',
                'working_start' => '09:00',
                'working_end' => '17:00',
                'slot_duration' => 30,
                'max_appointments_per_day' => 16,
                'status' => true,
            ],
            [
                'name' => 'Inspection & Survey',
                'code' => 'INS',
                'description' => 'Insurance inspection and survey management',
                'working_start' => '10:00',
                'working_end' => '16:00',
                'slot_duration' => 45,
                'max_appointments_per_day' => 8,
                'status' => true,
            ],
            [
                'name' => 'Complaint & Grievance',
                'code' => 'CGR',
                'description' => 'Public complaints and grievance handling',
                'working_start' => '09:30',
                'working_end' => '16:30',
                'slot_duration' => 30,
                'max_appointments_per_day' => 12,
                'status' => true,
            ],
            [
                'name' => 'Finance & Accounts',
                'code' => 'FIN',
                'description' => 'Financial matters, fee payments',
                'working_start' => '10:00',
                'working_end' => '15:00',
                'slot_duration' => 20,
                'max_appointments_per_day' => 15,
                'status' => true,
            ],
        ];

        foreach ($departments as $dept) {
            Department::firstOrCreate(['code' => $dept['code']], $dept);
        }

        $licDept = Department::where('code', 'LIC')->first();
        $cgrDept = Department::where('code', 'CGR')->first();
        $seedDemoAccounts = filter_var(
            env('SEED_DEMO_ACCOUNTS', app()->environment('local') ? 'true' : 'false'),
            FILTER_VALIDATE_BOOLEAN
        );

        // ── 4. Create Users ──────────────────────────────────────

        if ($seedDemoAccounts) {
            // Super Admin
            $adminUser = User::firstOrCreate(
                ['email' => 'admin@nia.gov.np'],
                [
                    'name' => 'NIA Administrator',
                    'password' => Hash::make('Admin@123'),
                    'phone' => '9800000001',
                    'email_verified_at' => now(),
                ]
            );
            $adminUser->assignRole('admin');
        }

        if (env('SEED_ADMIN_EMAIL') && env('SEED_ADMIN_PASSWORD')) {
            $companyAdmin = User::updateOrCreate(
                ['email' => env('SEED_ADMIN_EMAIL')],
                [
                    'name' => env('SEED_ADMIN_NAME', 'Company Administrator'),
                    'password' => Hash::make(env('SEED_ADMIN_PASSWORD')),
                    'phone' => env('SEED_ADMIN_PHONE'),
                    'designation' => 'Administrator',
                    'is_active' => true,
                    'email_verified_at' => now(),
                ]
            );

            $companyAdmin->assignRole('admin');
        }

        if ($seedDemoAccounts) {
            // Receptionist
            $recUser = User::firstOrCreate(
                ['email' => 'reception@nia.gov.np'],
                [
                    'name' => 'Reception Desk',
                    'password' => Hash::make('Reception@123'),
                    'phone' => '9800000002',
                    'department_id' => $licDept?->id,
                    'designation' => 'Receptionist',
                    'email_verified_at' => now(),
                ]
            );
            $recUser->assignRole('receptionist');

            // Staff Member
            $staffUser = User::firstOrCreate(
                ['email' => 'staff@nia.gov.np'],
                [
                    'name' => 'Ram Prasad Sharma',
                    'password' => Hash::make('Staff@123'),
                    'phone' => '9800000003',
                    'department_id' => $cgrDept?->id,
                    'designation' => 'Section Officer',
                    'email_verified_at' => now(),
                ]
            );
            $staffUser->assignRole('staff');
        }

        $this->command->info('✅ NIA system seeded successfully!');
        if ($seedDemoAccounts) {
            $this->command->info('   Demo Admin: admin@nia.gov.np / Admin@123');
            $this->command->info('   Demo Reception: reception@nia.gov.np / Reception@123');
            $this->command->info('   Demo Staff: staff@nia.gov.np / Staff@123');
        }
        if (env('SEED_ADMIN_EMAIL')) {
            $this->command->info('   Company Admin: '.env('SEED_ADMIN_EMAIL').' / configured in environment');
        }
    }
}
