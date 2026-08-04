<?php

use App\Models\Appointment;
use App\Models\Department;
use App\Models\User;
use App\Models\Visitor;
use App\Notifications\WorkflowNotification;
use App\Services\AppointmentNotificationService;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    foreach (['view appointments', 'edit appointments'] as $permission) {
        Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
    }

    Role::firstOrCreate(['name' => 'staff', 'guard_name' => 'web'])
        ->syncPermissions(['view appointments']);
    Role::firstOrCreate(['name' => 'secretary', 'guard_name' => 'web'])
        ->syncPermissions(['view appointments', 'edit appointments']);
    Role::firstOrCreate(['name' => 'receptionist', 'guard_name' => 'web'])
        ->syncPermissions(['view appointments', 'edit appointments']);
    Role::firstOrCreate(['name' => 'department_admin', 'guard_name' => 'web'])
        ->syncPermissions(['view appointments', 'edit appointments']);
});

it('notifies only the assigned officer and active secretary for an appointment', function () {
    $department = notificationDepartment('Notification Department', 'NTF');
    $otherDepartment = notificationDepartment('Other Notification Department', 'NTO');

    $officer = notificationUser($department, 'staff');
    $secretary = notificationUser($department, 'secretary');
    $unrelatedSecretary = notificationUser($department, 'secretary');
    $otherReceptionist = notificationUser($otherDepartment, 'receptionist');

    $officer->officerSecretaries()->attach($secretary->id, [
        'assignment_type' => 'primary',
        'is_active' => true,
    ]);

    $appointment = notificationAppointment($department, $officer);

    app(AppointmentNotificationService::class)->requested($appointment);

    expect($officer->notifications()->count())->toBe(1)
        ->and($secretary->notifications()->count())->toBe(1)
        ->and($unrelatedSecretary->notifications()->count())->toBe(0)
        ->and($otherReceptionist->notifications()->count())->toBe(0)
        ->and($secretary->notifications()->first()->data['appointment_code'])->toBe($appointment->appointment_code);
});

it('routes an unassigned request to the department queue without notifying another department', function () {
    $department = notificationDepartment('Queue Department', 'QUE');
    $otherDepartment = notificationDepartment('Outside Department', 'OUT');

    $receptionist = notificationUser($department, 'receptionist');
    $departmentAdmin = notificationUser($department, 'department_admin');
    $outsideAdmin = notificationUser($otherDepartment, 'department_admin');
    $appointment = notificationAppointment($department);

    app(AppointmentNotificationService::class)->requested($appointment);

    expect($receptionist->notifications()->count())->toBe(1)
        ->and($departmentAdmin->notifications()->count())->toBe(1)
        ->and($outsideAdmin->notifications()->count())->toBe(0);
});

it('provides an authenticated unread feed and saves mute preferences', function () {
    $department = notificationDepartment('Feed Department', 'FED');
    $officer = notificationUser($department, 'staff');

    $officer->notify(new WorkflowNotification([
        'category' => 'appointment',
        'event' => 'appointment_assigned',
        'title' => 'Appointment assigned',
        'message' => 'Appointment NIA-2026-00001 requires review.',
        'priority' => 'action',
        'audible' => true,
        'url' => '/dashboard',
        'appointment_code' => 'NIA-2026-00001',
    ]));

    $feed = $this->actingAs($officer)->getJson(route('notifications.feed'));

    $feed->assertOk()
        ->assertJsonPath('unread_count', 1)
        ->assertJsonPath('notifications.0.title', 'Appointment assigned')
        ->assertJsonPath('notifications.0.appointment_code', 'NIA-2026-00001')
        ->assertJsonPath('settings.sound_enabled', false);

    $this->patchJson(route('notifications.preferences'), [
        'sound_enabled' => true,
        'vibration_enabled' => true,
        'mute_action' => 'one_hour',
    ])->assertOk()
        ->assertJsonPath('settings.sound_enabled', true)
        ->assertJsonPath('settings.vibration_enabled', true)
        ->assertJsonPath('settings.muted', true);
});

it('prevents one employee from reading another employees notification', function () {
    $department = notificationDepartment('Private Feed Department', 'PFD');
    $recipient = notificationUser($department, 'staff');
    $otherEmployee = notificationUser($department, 'staff');

    $recipient->notify(new WorkflowNotification([
        'title' => 'Private workflow update',
        'url' => '/dashboard',
    ]));

    $notification = $recipient->notifications()->firstOrFail();

    $this->actingAs($otherEmployee)
        ->postJson(route('notifications.read', $notification->id))
        ->assertNotFound();

    expect($notification->fresh()->read_at)->toBeNull();
});

function notificationDepartment(string $name, string $code): Department
{
    return Department::create([
        'name' => $name,
        'code' => $code,
        'working_start' => '09:00',
        'working_end' => '17:00',
        'slot_duration' => 30,
        'max_appointments_per_day' => 10,
        'status' => true,
    ]);
}

function notificationUser(Department $department, string $role): User
{
    $user = User::factory()->create([
        'department_id' => $department->id,
        'is_active' => true,
        'email_verified_at' => now(),
    ]);
    $user->assignRole($role);

    return $user;
}

function notificationAppointment(Department $department, ?User $officer = null): Appointment
{
    $visitor = Visitor::create([
        'full_name' => 'Notification Visitor',
        'phone' => '98'.str_pad((string) random_int(0, 99999999), 8, '0', STR_PAD_LEFT),
        'email' => 'visitor'.str()->random(8).'@example.com',
    ]);

    return Appointment::create([
        'visitor_id' => $visitor->id,
        'department_id' => $department->id,
        'user_id' => $officer?->id,
        'appointment_date' => today()->addDay(),
        'appointment_time' => '10:00',
        'purpose' => 'Notification workflow test',
        'agenda' => 'Verify role-targeted notifications.',
        'status' => 'pending',
    ]);
}
