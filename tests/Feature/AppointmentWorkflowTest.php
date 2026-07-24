<?php

use App\Models\Appointment;
use App\Models\Department;
use App\Models\User;
use App\Models\Visitor;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    foreach ([
        'view appointments',
        'create appointments',
        'edit appointments',
        'confirm appointments',
        'cancel appointments',
    ] as $permission) {
        Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
    }

    $this->adminRole = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
    $this->adminRole->syncPermissions(Permission::all());

    $this->department = Department::create([
        'name' => 'Complaint & Grievance',
        'code' => 'CGR',
        'working_start' => '09:00',
        'working_end' => '11:00',
        'slot_duration' => 30,
        'max_appointments_per_day' => 4,
        'status' => true,
    ]);
});

it('allows a visitor to book an appointment', function () {
    Mail::fake();

    $appointmentDate = now()->next('Sunday')->toDateString();

    $response = $this->post(route('appointments.store'), [
        'full_name' => 'Sita Sharma',
        'phone' => '9800001111',
        'email' => 'sita@example.com',
        'department_id' => $this->department->id,
        'appointment_date' => $appointmentDate,
        'appointment_time' => '09:00',
        'purpose' => 'Insurance complaint follow-up',
        'agenda' => 'Discuss submitted claim documents.',
    ]);

    $appointment = Appointment::first();

    $response->assertRedirect(route('appointments.confirmation', $appointment->appointment_code));
    expect($appointment)
        ->not->toBeNull()
        ->and($appointment->status)->toBe('pending');
});

it('rejects duplicate appointment slots', function () {
    Visitor::create([
        'full_name' => 'Existing Visitor',
        'phone' => '9800002222',
        'email' => 'existing@example.com',
    ]);

    $appointmentDate = now()->next('Sunday')->toDateString();
    $visitor = Visitor::first();

    Appointment::create([
        'visitor_id' => $visitor->id,
        'department_id' => $this->department->id,
        'appointment_date' => $appointmentDate,
        'appointment_time' => '09:00',
        'purpose' => 'Existing booking',
        'agenda' => 'Existing agenda',
        'status' => 'pending',
    ]);

    $response = $this->from(route('appointments.book'))->post(route('appointments.store'), [
        'full_name' => 'Another Visitor',
        'phone' => '9800003333',
        'email' => 'another@example.com',
        'department_id' => $this->department->id,
        'appointment_date' => $appointmentDate,
        'appointment_time' => '09:00',
        'purpose' => 'New request',
        'agenda' => 'New agenda',
    ]);

    $response->assertRedirect(route('appointments.book'));
    $response->assertSessionHasErrors('appointment_time');
});

it('keeps tracking links public when phone number is not provided yet', function () {
    Visitor::create([
        'full_name' => 'Tracking Visitor',
        'phone' => '9800007777',
        'email' => 'tracking@example.com',
    ]);

    $visitor = Visitor::first();

    $appointment = Appointment::create([
        'visitor_id' => $visitor->id,
        'department_id' => $this->department->id,
        'appointment_date' => now()->next('Sunday')->toDateString(),
        'appointment_time' => '09:30',
        'purpose' => 'Track request',
        'agenda' => 'Check status',
        'status' => 'pending',
    ]);

    $this->get(route('appointments.track', ['code' => $appointment->appointment_code]))
        ->assertOk()
        ->assertSee('Please enter your phone number');
});

it('requires permission for walk-in registration', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('admin.appointments.walkin'))
        ->assertForbidden();
});

it('uses one-time signed officer approval links', function () {
    Mail::fake();

    $visitor = Visitor::create([
        'full_name' => 'Review Visitor',
        'phone' => '9800004444',
        'email' => 'review@example.com',
    ]);

    $appointment = Appointment::create([
        'visitor_id' => $visitor->id,
        'department_id' => $this->department->id,
        'appointment_date' => now()->next('Sunday')->toDateString(),
        'appointment_time' => '09:30',
        'purpose' => 'Officer review test',
        'agenda' => 'Review agenda',
        'status' => 'pending',
        'approval_token' => 'secure-review-token',
    ]);

    $approveUrl = URL::temporarySignedRoute(
        'officer.approve',
        now()->addDay(),
        ['appointment' => $appointment, 'token' => 'secure-review-token']
    );

    $this->post($approveUrl)->assertOk();

    $appointment->refresh();

    expect($appointment->status)->toBe('confirmed')
        ->and($appointment->approval_token)->toBeNull();

    $this->post($approveUrl)->assertForbidden();
});
