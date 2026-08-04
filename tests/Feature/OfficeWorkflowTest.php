<?php

use App\Models\Appointment;
use App\Models\AppointmentNote;
use App\Models\Department;
use App\Models\InternalMeetingRequest;
use App\Models\StaffAvailability;
use App\Models\User;
use App\Models\Visitor;
use Illuminate\Support\Facades\Mail;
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
        'manage own availability',
    ] as $permission) {
        Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
    }

    Role::firstOrCreate(['name' => 'staff', 'guard_name' => 'web'])
        ->syncPermissions(['view appointments', 'manage own availability']);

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

    Role::firstOrCreate(['name' => 'receptionist', 'guard_name' => 'web'])
        ->syncPermissions([
            'view appointments',
            'create appointments',
            'edit appointments',
            'confirm appointments',
            'cancel appointments',
            'mark complete appointments',
            'mark no-show appointments',
        ]);

    Role::firstOrCreate(['name' => 'secretary', 'guard_name' => 'web'])
        ->syncPermissions([
            'view appointments',
            'create appointments',
            'edit appointments',
            'mark complete appointments',
            'mark no-show appointments',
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

it('hides cross-department appointments even when they are assigned to the staff member', function () {
    [$ownDepartment, $otherDepartment] = createDepartments();

    $staff = User::factory()->create([
        'department_id' => $ownDepartment->id,
        'email_verified_at' => now(),
    ]);
    $staff->assignRole('staff');

    $ownAppointment = createAppointment($ownDepartment, 'Own Department Visitor', '9800007777', $staff);
    $mismatchedAppointment = createAppointment($otherDepartment, 'Restricted Visitor', '9800008888', $staff);

    $this->actingAs($staff)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee($ownAppointment->appointment_code)
        ->assertDontSee($mismatchedAppointment->appointment_code)
        ->assertDontSee($otherDepartment->name);

    $this->actingAs($staff)
        ->get(route('admin.appointments.index'))
        ->assertOk()
        ->assertSee($ownAppointment->appointment_code)
        ->assertDontSee($mismatchedAppointment->appointment_code)
        ->assertDontSee($otherDepartment->name);

    $this->actingAs($staff)
        ->get(route('admin.appointments.show', $mismatchedAppointment))
        ->assertForbidden();

    $this->actingAs($staff)
        ->get(route('admin.appointments.verify', ['code' => $mismatchedAppointment->appointment_code]))
        ->assertForbidden();

    $this->actingAs($staff)
        ->post(route('admin.appointments.confirm', $mismatchedAppointment), [
            'remarks' => 'This action must not be allowed.',
        ])
        ->assertForbidden();

    $this->actingAs($staff)
        ->get(route('admin.appointments.forward', $mismatchedAppointment))
        ->assertForbidden();

    $this->actingAs($staff)
        ->get(route('admin.appointments.reschedule', $mismatchedAppointment))
        ->assertForbidden();

    $this->actingAs($staff)
        ->post(route('admin.appointments.remarks.store', $mismatchedAppointment), [
            'remark_type' => 'internal',
            'remark' => 'This cross-department note must not be saved.',
        ])
        ->assertForbidden();

    expect($mismatchedAppointment->fresh()->status)->toBe('pending');
});

it('prevents staff from forwarding an appointment to another department', function () {
    Mail::fake();

    [$ownDepartment, $otherDepartment] = createDepartments();

    $staff = User::factory()->create([
        'department_id' => $ownDepartment->id,
        'email_verified_at' => now(),
    ]);
    $staff->assignRole('staff');

    $otherStaff = User::factory()->create([
        'department_id' => $otherDepartment->id,
        'email_verified_at' => now(),
    ]);
    $otherStaff->assignRole('staff');

    $appointment = createAppointment($ownDepartment, 'Forwarding Visitor', '9800009999', $staff);

    $this->actingAs($staff)
        ->post(route('admin.appointments.forward.store', $appointment), [
            'department_id' => $otherDepartment->id,
            'user_id' => $otherStaff->id,
            'remarks' => 'Attempting a cross-department transfer.',
        ])
        ->assertForbidden();

    $appointment->refresh();

    expect($appointment->department_id)->toBe($ownDepartment->id)
        ->and($appointment->user_id)->toBe($staff->id);
});

it('allows an administrator to repair a mismatched assignment by transferring it', function () {
    Mail::fake();

    [$sourceDepartment, $targetDepartment] = createDepartments();

    $admin = User::factory()->create(['email_verified_at' => now()]);
    $admin->assignRole('admin');

    $wrongStaff = User::factory()->create([
        'department_id' => $sourceDepartment->id,
        'email_verified_at' => now(),
    ]);
    $wrongStaff->assignRole('staff');

    $targetStaff = User::factory()->create([
        'department_id' => $targetDepartment->id,
        'email_verified_at' => now(),
    ]);
    $targetStaff->assignRole('staff');

    $appointment = createAppointment($targetDepartment, 'Repair Visitor', '9811110000', $wrongStaff);

    $this->actingAs($admin)
        ->get(route('admin.appointments.index'))
        ->assertOk()
        ->assertSee($appointment->appointment_code)
        ->assertSee('Department mismatch');

    $this->actingAs($admin)
        ->post(route('admin.appointments.forward.store', $appointment), [
            'department_id' => $targetDepartment->id,
            'user_id' => $targetStaff->id,
            'remarks' => 'Correcting the legacy department mismatch.',
        ])
        ->assertRedirect(route('admin.appointments.show', $appointment));

    $appointment->refresh();

    expect($appointment->department_id)->toBe($targetDepartment->id)
        ->and($appointment->user_id)->toBe($targetStaff->id);
});

it('prevents reception staff from registering a walk-in for another department', function () {
    [$ownDepartment, $otherDepartment] = createDepartments();

    $receptionist = User::factory()->create([
        'department_id' => $ownDepartment->id,
        'email_verified_at' => now(),
    ]);
    $receptionist->assignRole('receptionist');

    $this->actingAs($receptionist)
        ->get(route('admin.appointments.walkin'))
        ->assertOk()
        ->assertSee($ownDepartment->name)
        ->assertDontSee($otherDepartment->name);

    $this->actingAs($receptionist)
        ->post(route('admin.appointments.walkin.store'), [
            'full_name' => 'Walk-in Visitor',
            'phone' => '9811112222',
            'email' => 'walkin@example.com',
            'department_id' => $otherDepartment->id,
            'appointment_time' => '10:00',
            'purpose' => 'Cross-department walk-in attempt.',
            'agenda' => 'Should be rejected.',
        ])
        ->assertForbidden();

    expect(Appointment::count())->toBe(0);
});

it('allows a secretary to register a pre-approved director appointment', function () {
    Mail::fake();

    [$ownDepartment] = createDepartments();

    $secretary = User::factory()->create([
        'department_id' => $ownDepartment->id,
        'designation' => 'Executive Secretary',
        'email_verified_at' => now(),
    ]);
    $secretary->assignRole('receptionist');

    $director = User::factory()->create([
        'department_id' => $ownDepartment->id,
        'designation' => 'Executive Director',
        'email_verified_at' => now(),
    ]);
    $director->assignRole('staff');

    $appointmentDate = now()->next('Sunday')->toDateString();

    $response = $this->actingAs($secretary)
        ->post(route('admin.appointments.manual.store'), [
            'full_name' => 'Pre-approved Visitor',
            'phone' => '9812223333',
            'email' => 'preapproved@example.com',
            'company_name' => 'Example Organization',
            'department_id' => $ownDepartment->id,
            'host_user_id' => $director->id,
            'appointment_date' => $appointmentDate,
            'appointment_time' => '10:00',
            'purpose' => 'Meet the executive director',
            'agenda' => 'Discuss an approved policy matter.',
            'authorized_by' => 'Executive Director — verbal invitation',
            'internal_remarks' => 'Secretary verified the invitation by phone.',
            'visitor_instructions' => 'Bring the original invitation letter to reception.',
        ]);

    $appointment = Appointment::first();

    $response->assertRedirect(route('admin.appointments.show', $appointment));

    expect($appointment)
        ->not->toBeNull()
        ->source->toBe('pre_approved')
        ->status->toBe('confirmed')
        ->created_by->toBe($secretary->id)
        ->user_id->toBe($director->id)
        ->authorized_by->toBe('Executive Director — verbal invitation')
        ->notes->toBe('Secretary verified the invitation by phone.')
        ->visitor_instructions->toBe('Bring the original invitation letter to reception.')
        ->and($appointment->activities()->where('action', 'pre_approved_created')->exists())->toBeTrue();

    $this->actingAs($secretary)
        ->get(route('admin.appointments.show', $appointment))
        ->assertOk()
        ->assertSee('Pre-approved')
        ->assertSee('Executive Director — verbal invitation')
        ->assertSee('Secretary verified the invitation by phone.')
        ->assertSee('Bring the original invitation letter to reception.');
});

it('keeps secretary-created appointments inside the secretary department', function () {
    [$ownDepartment, $otherDepartment] = createDepartments();

    $secretary = User::factory()->create([
        'department_id' => $ownDepartment->id,
        'designation' => 'Secretary',
        'email_verified_at' => now(),
    ]);
    $secretary->assignRole('receptionist');

    $otherDirector = User::factory()->create([
        'department_id' => $otherDepartment->id,
        'designation' => 'Director',
        'email_verified_at' => now(),
    ]);
    $otherDirector->assignRole('staff');

    $response = $this->actingAs($secretary)
        ->get(route('admin.appointments.manual'));

    $response
        ->assertOk()
        ->assertSee($ownDepartment->name)
        ->assertDontSee($otherDirector->name);

    expect($response->viewData('departments')->pluck('id')->all())
        ->toBe([$ownDepartment->id]);

    $this->actingAs($secretary)
        ->post(route('admin.appointments.manual.store'), [
            'full_name' => 'Restricted Visitor',
            'phone' => '9813334444',
            'department_id' => $otherDepartment->id,
            'host_user_id' => $otherDirector->id,
            'appointment_date' => now()->next('Sunday')->toDateString(),
            'appointment_time' => '10:00',
            'purpose' => 'Cross-department attempt',
            'authorized_by' => 'Other Director',
        ])
        ->assertForbidden();

    expect(Appointment::count())->toBe(0);
});

it('stores private remarks separately from visitor instructions', function () {
    Mail::fake();

    [$ownDepartment] = createDepartments();

    $staff = User::factory()->create([
        'department_id' => $ownDepartment->id,
        'email_verified_at' => now(),
    ]);
    $staff->assignRole('staff');

    $appointment = createAppointment($ownDepartment, 'Remark Visitor', '9814445555', $staff);

    $this->actingAs($staff)
        ->post(route('admin.appointments.remarks.store', $appointment), [
            'remark_type' => 'visitor_instruction',
            'remark' => 'Please report to the executive reception desk.',
        ])
        ->assertSessionHas('success');

    $this->actingAs($staff)
        ->post(route('admin.appointments.remarks.store', $appointment), [
            'remark_type' => 'meeting_outcome',
            'remark' => 'Director requested a revised document next week.',
        ])
        ->assertSessionHas('success');

    $appointment->refresh();

    expect($appointment->visitor_instructions)->toContain('Please report to the executive reception desk.')
        ->and($appointment->notes)->toContain('Meeting outcome: Director requested a revised document next week.')
        ->and($appointment->activities()->where('action', 'visitor_instruction')->exists())->toBeTrue()
        ->and($appointment->activities()->where('action', 'meeting_outcome')->exists())->toBeTrue();

    $this->get(route('appointments.track', [
        'code' => $appointment->appointment_code,
        'phone' => $appointment->visitor->phone,
    ]))
        ->assertOk()
        ->assertSee('Please report to the executive reception desk.')
        ->assertDontSee('Director requested a revised document next week.');

    $receptionist = User::factory()->create(['department_id' => $ownDepartment->id]);
    $receptionist->assignRole('receptionist');

    $this->actingAs($receptionist)
        ->get(route('admin.appointments.show', $appointment))
        ->assertOk()
        ->assertSee('Please report to the executive reception desk.')
        ->assertDontSee('Director requested a revised document next week.');
});

it('limits a secretary to appointments of explicitly assigned officers', function () {
    [$department] = createDepartments();

    $assignedOfficer = User::factory()->create([
        'department_id' => $department->id,
        'designation' => 'Director',
    ]);
    $assignedOfficer->assignRole('staff');

    $otherOfficer = User::factory()->create([
        'department_id' => $department->id,
        'designation' => 'Deputy Director',
    ]);
    $otherOfficer->assignRole('staff');

    $secretary = User::factory()->create([
        'department_id' => $department->id,
        'designation' => 'Executive Secretary',
    ]);
    $secretary->assignRole('secretary');
    $secretary->secretaryOfficers()->attach($assignedOfficer->id, [
        'assignment_type' => 'primary',
        'is_active' => true,
        'valid_from' => today(),
    ]);

    $visible = createAppointment($department, 'Director Visitor', '9815550001', $assignedOfficer);
    $restricted = createAppointment($department, 'Other Officer Visitor', '9815550002', $otherOfficer);

    $this->actingAs($secretary)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Executive Secretary Dashboard')
        ->assertSee($assignedOfficer->name)
        ->assertSee($visible->appointment_code)
        ->assertDontSee($restricted->appointment_code);

    $this->actingAs($secretary)
        ->get(route('admin.appointments.show', $restricted))
        ->assertForbidden();
});

it('separates secretary briefings from officer private preparation', function () {
    [$department] = createDepartments();

    $officer = User::factory()->create(['department_id' => $department->id, 'designation' => 'Director']);
    $officer->assignRole('staff');

    $secretary = User::factory()->create(['department_id' => $department->id, 'designation' => 'Executive Secretary']);
    $secretary->assignRole('secretary');
    $secretary->secretaryOfficers()->attach($officer->id, [
        'assignment_type' => 'primary',
        'is_active' => true,
        'valid_from' => today(),
    ]);

    $appointment = createAppointment($department, 'Executive Visitor', '9815550003', $officer);

    $this->actingAs($secretary)->post(route('admin.appointments.remarks.store', $appointment), [
        'remark_type' => 'briefing',
        'remark' => 'Visitor has submitted the policy summary and financial annex.',
    ])->assertSessionHas('success');

    $this->actingAs($officer)->post(route('admin.appointments.remarks.store', $appointment), [
        'remark_type' => 'officer_private',
        'remark' => 'Ask about the unresolved audit observation.',
    ])->assertSessionHas('success');

    expect(AppointmentNote::where('type', 'briefing')->exists())->toBeTrue()
        ->and(AppointmentNote::where('type', 'officer_private')->exists())->toBeTrue();

    $this->actingAs($officer)
        ->get(route('admin.appointments.show', $appointment))
        ->assertOk()
        ->assertSee('Visitor has submitted the policy summary')
        ->assertSee('Ask about the unresolved audit observation');

    $this->actingAs($secretary)
        ->get(route('admin.appointments.show', $appointment))
        ->assertOk()
        ->assertSee('Visitor has submitted the policy summary')
        ->assertDontSee('Ask about the unresolved audit observation');
});

it('creates follow-up actions without changing appointment ownership', function () {
    [$department] = createDepartments();

    $officer = User::factory()->create(['department_id' => $department->id]);
    $officer->assignRole('staff');
    $followUpOwner = User::factory()->create(['department_id' => $department->id]);
    $followUpOwner->assignRole('staff');
    $appointment = createAppointment($department, 'Follow-up Visitor', '9815550004', $officer);

    $this->actingAs($officer)->post(route('admin.appointments.remarks.store', $appointment), [
        'remark_type' => 'follow_up',
        'remark' => 'Prepare the requested licensing clarification letter.',
        'recipient_id' => $followUpOwner->id,
        'due_date' => today()->addDays(2)->toDateString(),
    ])->assertSessionHas('success');

    expect($appointment->fresh()->user_id)->toBe($officer->id);

    $this->actingAs($followUpOwner)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Prepare the requested licensing clarification letter.');
});

it('removes an officers blocked time from generated appointment slots', function () {
    [$department] = createDepartments();
    $date = now()->next('Sunday')->toDateString();

    $officer = User::factory()->create(['department_id' => $department->id, 'designation' => 'Director']);
    $officer->assignRole('staff');
    $otherOfficer = User::factory()->create(['department_id' => $department->id, 'designation' => 'Deputy Director']);
    $otherOfficer->assignRole('staff');

    $this->actingAs($officer)->post(route('availability.store'), [
        'date' => $date,
        'start_time' => '09:00',
        'end_time' => '10:00',
        'type' => 'blocked',
        'reason' => 'Board meeting',
    ])->assertSessionHas('success');

    expect(StaffAvailability::where('user_id', $officer->id)->exists())->toBeTrue();

    $blockedResponse = $this->getJson(route('appointments.slots', [
        'department_id' => $department->id,
        'host_user_id' => $officer->id,
        'date' => $date,
    ]))->assertOk();

    $otherResponse = $this->getJson(route('appointments.slots', [
        'department_id' => $department->id,
        'host_user_id' => $otherOfficer->id,
        'date' => $date,
    ]))->assertOk();

    expect(collect($blockedResponse->json('slots'))->firstWhere('time', '09:00')['available'])->toBeFalse()
        ->and(collect($blockedResponse->json('slots'))->firstWhere('time', '09:00')['staff_unavailable'])->toBeTrue()
        ->and(collect($otherResponse->json('slots'))->firstWhere('time', '09:00')['available'])->toBeTrue();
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
        'meeting_date' => now()->next('Sunday')->toDateString(),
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
