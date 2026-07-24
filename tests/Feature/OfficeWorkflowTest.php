<?php

use App\Models\Appointment;
use App\Models\Department;
use App\Models\InternalMeetingRequest;
use App\Models\User;
use App\Models\Visitor;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    foreach ([
        'view appointments',
        'create appointments',
        'edit appointments',
        'confirm appointments',
        'cancel appointments',
        'mark complete appointments',
        'mark no-show appointments',
        'view users',
        'view reports',
    ] as $permission) {
        Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
    }

    Role::firstOrCreate(['name' => 'staff', 'guard_name' => 'web'])
        ->syncPermissions(['view appointments']);

    Role::firstOrCreate(['name' => 'department_admin', 'guard_name' => 'web'])
        ->syncPermissions([
            'view appointments',
            'edit appointments',
            'confirm appointments',
            'cancel appointments',
            'mark complete appointments',
            'mark no-show appointments',
            'view users',
            'view reports',
        ]);

    $adminRole = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
    $adminRole->syncPermissions(Permission::all());
});

it('shows only department appointments to a department admin', function () {
    [$ownDepartment, $otherDepartment] = createDepartments();

    $departmentAdmin = User::factory()->create([
        'department_id' => $ownDepartment->id,
        'email_verified_at' => now(),
    ]);
    $departmentAdmin->assignRole('department_admin');

    $ownAppointment = createAppointment($ownDepartment, 'Own Visitor', '9800001111');
    $otherAppointment = createAppointment($otherDepartment, 'Other Visitor', '9800002222');

    $response = $this->actingAs($departmentAdmin)->get(route('admin.appointments.index'));

    $response->assertOk()
        ->assertSee($ownAppointment->appointment_code)
        ->assertDontSee($otherAppointment->appointment_code);
});

it('allows staff to verify only appointments visible to them', function () {
    [$ownDepartment, $otherDepartment] = createDepartments();

    $staff = User::factory()->create([
        'department_id' => $ownDepartment->id,
        'email_verified_at' => now(),
    ]);
    $staff->assignRole('staff');

    $ownAppointment = createAppointment($ownDepartment, 'Own Visitor', '9800003333', $staff);
    $otherAppointment = createAppointment($otherDepartment, 'Other Visitor', '9800004444');

    $this->actingAs($staff)
        ->get(route('admin.appointments.verify', ['code' => $ownAppointment->appointment_code]))
        ->assertOk()
        ->assertSee($ownAppointment->appointment_code);

    $this->actingAs($staff)
        ->get(route('admin.appointments.verify', ['code' => $otherAppointment->appointment_code]))
        ->assertForbidden();
});

it('allows assigned staff to confirm their own appointment with remarks', function () {
    [$ownDepartment] = createDepartments();

    $staff = User::factory()->create([
        'department_id' => $ownDepartment->id,
        'email_verified_at' => now(),
    ]);
    $staff->assignRole('staff');

    $appointment = createAppointment($ownDepartment, 'Assigned Visitor', '9800005555', $staff);

    $this->actingAs($staff)->post(route('admin.appointments.confirm', $appointment), [
        'remarks' => 'Reviewed agenda and time is acceptable.',
    ])->assertSessionHas('success');

    $appointment->refresh();

    expect($appointment->status)->toBe('confirmed')
        ->and($appointment->activities()->where('action', 'confirmed')->where('description', 'Reviewed agenda and time is acceptable.')->exists())->toBeTrue();
});

it('prevents staff from confirming appointments assigned to another employee', function () {
    [$ownDepartment] = createDepartments();

    $staff = User::factory()->create([
        'department_id' => $ownDepartment->id,
        'email_verified_at' => now(),
    ]);
    $staff->assignRole('staff');

    $otherStaff = User::factory()->create([
        'department_id' => $ownDepartment->id,
        'email_verified_at' => now(),
    ]);
    $otherStaff->assignRole('staff');

    $appointment = createAppointment($ownDepartment, 'Other Assigned Visitor', '9800006666', $otherStaff);

    $this->actingAs($staff)->post(route('admin.appointments.confirm', $appointment), [
        'remarks' => 'Trying to confirm another employee appointment.',
    ])->assertForbidden();
});

it('records timeline activity for internal requests', function () {
    [$requesterDepartment, $targetDepartment] = createDepartments();

    $requester = User::factory()->create([
        'department_id' => $requesterDepartment->id,
        'email_verified_at' => now(),
    ]);
    $requester->assignRole('staff');

    $departmentAdmin = User::factory()->create([
        'department_id' => $targetDepartment->id,
        'email_verified_at' => now(),
    ]);
    $departmentAdmin->assignRole('department_admin');

    $forwardTarget = User::factory()->create([
        'department_id' => $targetDepartment->id,
        'email_verified_at' => now(),
    ]);
    $forwardTarget->assignRole('staff');

    $this->actingAs($requester)->post(route('internal-requests.store'), [
        'target_department_id' => $targetDepartment->id,
        'meeting_date' => now()->addDay()->toDateString(),
        'meeting_time' => '10:00',
        'subject' => 'Policy review meeting',
        'agenda' => 'Discuss pending policy documents.',
        'priority' => 'normal',
    ]);

    $internalRequest = InternalMeetingRequest::first();

    $this->actingAs($departmentAdmin)->post(route('internal-requests.forward', $internalRequest), [
        'target_user_id' => $forwardTarget->id,
        'remarks' => 'Forwarding to the responsible section officer.',
    ]);

    expect($internalRequest->activities()->pluck('action')->all())
        ->toContain('created')
        ->toContain('forwarded');
});

function createDepartments(): array
{
    return [
        Department::create([
            'name' => 'Inspection & Survey',
            'code' => 'INS',
            'working_start' => '09:00',
            'working_end' => '11:00',
            'slot_duration' => 30,
            'max_appointments_per_day' => 4,
            'status' => true,
        ]),
        Department::create([
            'name' => 'Executive Director',
            'code' => 'EXD',
            'working_start' => '10:00',
            'working_end' => '12:00',
            'slot_duration' => 30,
            'max_appointments_per_day' => 4,
            'status' => true,
        ]),
    ];
}

function createAppointment(Department $department, string $visitorName, string $phone, ?User $staff = null): Appointment
{
    $visitor = Visitor::create([
        'full_name' => $visitorName,
        'phone' => $phone,
        'email' => str($visitorName)->slug().'@example.com',
    ]);

    return Appointment::create([
        'visitor_id' => $visitor->id,
        'department_id' => $department->id,
        'user_id' => $staff?->id,
        'appointment_date' => now()->addDay()->toDateString(),
        'appointment_time' => '10:00',
        'purpose' => 'Office appointment',
        'agenda' => 'Discuss required documents.',
        'status' => 'pending',
    ]);
}
