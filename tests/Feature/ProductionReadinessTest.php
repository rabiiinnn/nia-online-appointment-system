<?php

use App\Models\Appointment;
use App\Models\Department;
use App\Models\InternalMeetingRequest;
use App\Models\StaffAvailability;
use App\Models\SystemAuditLog;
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
        'delete appointments',
        'confirm appointments',
        'cancel appointments',
        'mark complete appointments',
        'mark no-show appointments',
        'view departments',
        'create departments',
        'edit departments',
        'delete departments',
        'view users',
        'create users',
        'edit users',
        'delete users',
        'view reports',
        'view audit logs',
        'manage own availability',
    ] as $permission) {
        Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
    }

    foreach (['staff', 'secretary', 'receptionist', 'department_admin', 'admin'] as $role) {
        Role::firstOrCreate(['name' => $role, 'guard_name' => 'web']);
    }

    Role::findByName('staff')->syncPermissions(['view appointments', 'manage own availability']);
    Role::findByName('secretary')->syncPermissions(['view appointments', 'create appointments', 'edit appointments']);
    Role::findByName('department_admin')->syncPermissions(['view appointments', 'edit appointments', 'view users', 'view reports']);
    Role::findByName('admin')->syncPermissions(Permission::all());
});

it('protects confirmation details and provides phone-free signed tracking links', function () {
    $department = productionDepartment();
    $appointment = productionAppointment($department);

    $this->get(route('appointments.confirmation', $appointment->appointment_code))
        ->assertForbidden();

    $confirmationUrl = URL::temporarySignedRoute(
        'appointments.confirmation',
        now()->addMinutes(10),
        ['code' => $appointment->appointment_code]
    );

    $this->get($confirmationUrl)
        ->assertOk()
        ->assertSee($appointment->visitor->full_name)
        ->assertHeader('Cache-Control', 'max-age=0, no-store, private');

    $trackingUrl = URL::temporarySignedRoute(
        'appointments.track',
        now()->addDay(),
        ['code' => $appointment->appointment_code]
    );

    expect($trackingUrl)->not->toContain('phone=');

    $this->get($trackingUrl)
        ->assertOk()
        ->assertSee($appointment->visitor->full_name);

    $this->get(route('appointments.track', ['code' => $appointment->appointment_code]))
        ->assertOk()
        ->assertDontSee($appointment->visitor->full_name)
        ->assertSee('Please enter your phone number');
});

it('requires privacy acknowledgement and keeps visitor details as appointment snapshots', function () {
    Mail::fake();
    config()->set('appointments.booking.captcha_enabled', false);
    $department = productionDepartment();
    $date = now()->next('Sunday')->toDateString();

    $base = [
        'phone' => '9801234567',
        'email' => 'first@example.com',
        'department_id' => $department->id,
        'appointment_date' => $date,
        'purpose' => 'Licensing consultation',
        'agenda' => 'Review the submitted licensing documents.',
    ];

    $this->from(route('appointments.book'))->post(route('appointments.store'), [
        ...$base,
        'full_name' => 'First Visitor Name',
        'appointment_time' => '09:00',
    ])->assertSessionHasErrors('privacy_acknowledged');

    $this->post(route('appointments.store'), [
        ...$base,
        'full_name' => 'First Visitor Name',
        'appointment_time' => '09:00',
        'privacy_acknowledged' => '1',
    ])->assertRedirect();

    $this->post(route('appointments.store'), [
        ...$base,
        'full_name' => 'Corrected Visitor Name',
        'email' => 'corrected@example.com',
        'appointment_time' => '09:30',
        'privacy_acknowledged' => '1',
    ])->assertRedirect();

    expect(Visitor::where('phone', '9801234567')->count())->toBe(2)
        ->and(Appointment::count())->toBe(2)
        ->and(Appointment::oldest()->first()->visitor->full_name)->toBe('First Visitor Name')
        ->and(Appointment::orderByDesc('id')->first()->visitor->full_name)->toBe('Corrected Visitor Name');
});

it('deactivates departments without deleting appointment history', function () {
    $admin = User::factory()->create(['is_active' => true]);
    $admin->assignRole('admin');
    $department = productionDepartment();
    $appointment = productionAppointment($department);

    $this->actingAs($admin)
        ->delete(route('admin.departments.destroy', $department))
        ->assertSessionHas('warning');

    expect($department->fresh()->status)->toBeFalse()
        ->and($appointment->fresh())->not->toBeNull();
});

it('creates verified employees with strong passwords and protects active assignments', function () {
    $admin = User::factory()->create(['is_active' => true]);
    $admin->assignRole('admin');
    $department = productionDepartment();

    $this->actingAs($admin)->post(route('admin.users.store'), [
        'name' => 'Government Officer',
        'email' => 'officer@nia.gov.np',
        'password' => 'Strong-Access!2026',
        'role' => 'staff',
        'department_id' => $department->id,
        'designation' => 'Section Officer',
        'phone' => '9800000099',
    ])->assertSessionHas('success');

    $officer = User::where('email', 'officer@nia.gov.np')->firstOrFail();
    expect($officer->email_verified_at)->not->toBeNull()
        ->and(SystemAuditLog::where('event', 'employee_created')->where('subject_id', $officer->id)->exists())->toBeTrue();

    $this->actingAs($admin)
        ->get(route('admin.audit-logs.index'))
        ->assertOk()
        ->assertSee('Employee Created');

    productionAppointment($department, $officer);

    $this->actingAs($admin)->put(route('admin.users.update', $officer), [
        'name' => $officer->name,
        'email' => $officer->email,
        'role' => 'staff',
        'department_id' => $department->id,
        'designation' => $officer->designation,
        'phone' => $officer->phone,
        'is_active' => '0',
    ])->assertSessionHasErrors('is_active');

    expect($officer->fresh()->is_active)->toBeTrue();
});

it('lets an assigned secretary coordinate the officers internal requests and blocks invalid transitions', function () {
    [$requesterDepartment, $executiveDepartment] = [productionDepartment('Policy', 'POL'), productionDepartment('Executive', 'EXE')];
    $requester = User::factory()->create(['department_id' => $requesterDepartment->id, 'is_active' => true]);
    $requester->assignRole('staff');
    $officer = User::factory()->create(['department_id' => $executiveDepartment->id, 'is_active' => true]);
    $officer->assignRole('staff');
    $secretary = User::factory()->create(['department_id' => $executiveDepartment->id, 'is_active' => true]);
    $secretary->assignRole('secretary');
    $secretary->secretaryOfficers()->attach($officer->id, [
        'assignment_type' => 'primary',
        'is_active' => true,
        'valid_from' => today(),
    ]);

    $this->actingAs($requester)->post(route('internal-requests.store'), [
        'target_department_id' => $executiveDepartment->id,
        'target_user_id' => $officer->id,
        'meeting_date' => now()->next('Sunday')->toDateString(),
        'meeting_time' => '10:00',
        'subject' => 'Executive policy briefing',
        'agenda' => 'Review the regulatory policy decision.',
        'priority' => 'high',
    ])->assertRedirect();

    $internalRequest = InternalMeetingRequest::firstOrFail();
    expect($secretary->notifications()->count())->toBe(1);

    $this->actingAs($secretary)
        ->get(route('internal-requests.show', $internalRequest))
        ->assertOk()
        ->assertSee('Decision');

    $this->actingAs($secretary)->post(route('internal-requests.status', $internalRequest), [
        'status' => 'accepted',
        'remarks' => 'Accepted on behalf of the executive office.',
    ])->assertSessionHas('success');

    $this->actingAs($secretary)->post(route('internal-requests.status', $internalRequest), [
        'status' => 'accepted',
        'remarks' => 'Duplicate transition.',
    ])->assertSessionHasErrors('status');
});

it('uses one officer calendar for accepted internal meetings and public appointments', function () {
    $department = productionDepartment('Executive Office', 'EXE');
    $requester = User::factory()->create(['department_id' => $department->id, 'is_active' => true]);
    $requester->assignRole('staff');
    $officer = User::factory()->create(['department_id' => $department->id, 'is_active' => true]);
    $officer->assignRole('staff');
    $date = now()->next('Sunday')->toDateString();

    $internalRequest = InternalMeetingRequest::create([
        'requester_id' => $requester->id,
        'target_department_id' => $department->id,
        'target_user_id' => $officer->id,
        'meeting_date' => $date,
        'meeting_time' => '09:30',
        'subject' => 'Executive briefing',
        'agenda' => 'Brief the executive about a regulatory decision.',
        'priority' => 'normal',
        'status' => 'accepted',
    ]);

    $response = $this->getJson(route('appointments.slots', [
        'department_id' => $department->id,
        'host_user_id' => $officer->id,
        'date' => $date,
    ]))->assertOk();

    expect(collect($response->json('slots'))->firstWhere('time', '09:30')['available'])->toBeFalse()
        ->and(collect($department->getAvailableSlots($date, null, $officer->id, $internalRequest->id))
            ->firstWhere('time', '09:30')['available'])->toBeTrue();
});

it('removes slots that partially overlap blocked time and never extends beyond office hours', function () {
    $department = productionDepartment();
    $officer = User::factory()->create(['department_id' => $department->id, 'is_active' => true]);
    $officer->assignRole('staff');
    $date = now()->next('Sunday')->toDateString();

    StaffAvailability::create([
        'user_id' => $officer->id,
        'date' => $date,
        'start_time' => '09:15',
        'end_time' => '09:20',
        'type' => 'blocked',
        'reason' => 'Executive call',
    ]);

    $slots = collect($department->getAvailableSlots($date, null, $officer->id));
    expect($slots->firstWhere('time', '09:00')['available'])->toBeFalse();

    $department->update(['working_end' => '09:45']);
    expect(collect($department->fresh()->getAvailableSlots($date))->pluck('time')->all())
        ->toBe(['09:00']);
});

it('fails public booking closed in production when recaptcha keys are missing', function () {
    $this->app['env'] = 'production';
    config()->set('appointments.booking.captcha_enabled', true);
    config()->set('appointments.booking.captcha_driver', 'recaptcha');
    config()->set('services.recaptcha.site_key');
    config()->set('services.recaptcha.secret_key');

    $this->get(route('appointments.book'))->assertStatus(503);
});

function productionDepartment(string $name = 'Licensing', string $code = 'LIC'): Department
{
    return Department::create([
        'name' => $name,
        'code' => $code,
        'working_start' => '09:00',
        'working_end' => '11:00',
        'slot_duration' => 30,
        'max_appointments_per_day' => 8,
        'status' => true,
    ]);
}

function productionAppointment(Department $department, ?User $officer = null): Appointment
{
    $visitor = Visitor::create([
        'full_name' => 'Protected Visitor',
        'phone' => '9800000011',
        'email' => 'protected@example.com',
    ]);

    return Appointment::create([
        'visitor_id' => $visitor->id,
        'department_id' => $department->id,
        'user_id' => $officer?->id,
        'appointment_date' => now()->next('Sunday')->toDateString(),
        'appointment_time' => '10:00',
        'purpose' => 'Official appointment',
        'agenda' => 'Review official documents.',
        'status' => 'pending',
    ]);
}
