<?php

use App\Models\Appointment;
use App\Models\Department;
use App\Models\User;
use App\Models\Visitor;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

function appointmentBookingCaptchaPayload(): array
{
    $challenges = session('appointment_booking_captchas', []);
    $token = array_key_last($challenges);

    expect($token)->not->toBeNull();

    return [
        'captcha_token' => $token,
        'captcha_answer' => $challenges[$token]['answer'],
        'privacy_acknowledged' => '1',
    ];
}

beforeEach(function () {
    // Keep the default booking tests independent from developer/production secrets.
    // Dedicated reCAPTCHA tests below opt into test keys explicitly.
    config()->set('services.recaptcha.site_key');
    config()->set('services.recaptcha.secret_key');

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
    $this->get(route('appointments.book'))->assertOk();
    $captcha = appointmentBookingCaptchaPayload();

    $response = $this->post(route('appointments.store'), [
        'full_name' => 'Sita Sharma',
        'phone' => '9800001111',
        'email' => 'sita@example.com',
        'department_id' => $this->department->id,
        'appointment_date' => $appointmentDate,
        'appointment_time' => '09:00',
        'purpose' => 'Insurance complaint follow-up',
        'agenda' => 'Discuss submitted claim documents.',
        ...$captcha,
    ]);

    $appointment = Appointment::first();

    $response->assertRedirectContains('/appointment/confirmation/'.$appointment->appointment_code);
    expect($appointment)
        ->not->toBeNull()
        ->and($appointment->status)->toBe('pending');
});

it('routes a public executive meeting request to the selected officer', function () {
    Mail::fake();

    $officerRole = Role::firstOrCreate(['name' => 'staff', 'guard_name' => 'web']);
    $officerRole->syncPermissions(['view appointments']);
    $officer = User::factory()->create([
        'department_id' => $this->department->id,
        'designation' => 'Executive Director',
        'is_active' => true,
    ]);
    $officer->assignRole('staff');

    $appointmentDate = now()->next('Sunday')->toDateString();
    $this->get(route('appointments.book'))
        ->assertOk()
        ->assertSee('Preferred Officer / Meeting Host')
        ->assertSee($officer->name);
    $captcha = appointmentBookingCaptchaPayload();

    $this->post(route('appointments.store'), [
        'full_name' => 'Executive Meeting Visitor',
        'phone' => '9800099001',
        'email' => 'executive.visitor@example.com',
        'department_id' => $this->department->id,
        'host_user_id' => $officer->id,
        'appointment_date' => $appointmentDate,
        'appointment_time' => '09:00',
        'purpose' => 'Request a meeting with the executive director',
        'agenda' => 'Discuss an insurance policy matter.',
        ...$captcha,
    ])->assertRedirect();

    expect(Appointment::first()->user_id)->toBe($officer->id);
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

    $this->get(route('appointments.book'))->assertOk();
    $captcha = appointmentBookingCaptchaPayload();

    $response = $this->from(route('appointments.book'))->post(route('appointments.store'), [
        'full_name' => 'Another Visitor',
        'phone' => '9800003333',
        'email' => 'another@example.com',
        'department_id' => $this->department->id,
        'appointment_date' => $appointmentDate,
        'appointment_time' => '09:00',
        'purpose' => 'New request',
        'agenda' => 'New agenda',
        ...$captcha,
    ]);

    $response->assertRedirect(route('appointments.book'));
    $response->assertSessionHasErrors('appointment_time');
});

it('requires a valid one-time human verification answer', function () {
    $appointmentDate = now()->next('Sunday')->toDateString();
    $this->get(route('appointments.book'))
        ->assertOk()
        ->assertSee('Security check');
    $captcha = appointmentBookingCaptchaPayload();

    $booking = [
        'full_name' => 'Captcha Visitor',
        'phone' => '9800004444',
        'email' => 'captcha@example.com',
        'department_id' => $this->department->id,
        'appointment_date' => $appointmentDate,
        'appointment_time' => '09:00',
        'purpose' => 'Verify booking protection',
        'agenda' => 'Test the human verification flow.',
        ...$captcha,
    ];

    $this->from(route('appointments.book'))
        ->post(route('appointments.store'), [
            ...$booking,
            'captcha_answer' => $captcha['captcha_answer'] + 1,
        ])
        ->assertRedirect(route('appointments.book'))
        ->assertSessionHasErrors('captcha_answer');

    $this->from(route('appointments.book'))
        ->post(route('appointments.store'), $booking)
        ->assertRedirect(route('appointments.book'))
        ->assertSessionHasErrors('captcha_answer');

    expect(Appointment::count())->toBe(0);
});

it('renders and verifies Google recaptcha before creating an appointment', function () {
    Mail::fake();
    Http::fake([
        'https://www.google.com/recaptcha/api/siteverify' => Http::response([
            'success' => true,
            'hostname' => 'localhost',
        ]),
    ]);
    config()->set('appointments.booking.captcha_driver', 'recaptcha');
    config()->set('services.recaptcha.site_key', 'test-site-key');
    config()->set('services.recaptcha.secret_key', 'test-secret-key');

    $this->get(route('appointments.book'))
        ->assertOk()
        ->assertSee('Security verification')
        ->assertSee('test-site-key', false)
        ->assertSee('google.com/recaptcha/api.js', false);

    $appointmentDate = now()->next('Sunday')->toDateString();

    $this->post(route('appointments.store'), [
        'full_name' => 'Verified Visitor',
        'phone' => '9800006666',
        'email' => 'verified@example.com',
        'department_id' => $this->department->id,
        'appointment_date' => $appointmentDate,
        'appointment_time' => '09:00',
        'purpose' => 'Verified public booking',
        'agenda' => 'Confirm Google reCAPTCHA verification.',
        'g-recaptcha-response' => 'valid-one-time-token',
        'privacy_acknowledged' => '1',
    ])->assertRedirect();

    Http::assertSent(fn ($request) => $request->url() === 'https://www.google.com/recaptcha/api/siteverify'
        && $request['secret'] === 'test-secret-key'
        && $request['response'] === 'valid-one-time-token');

    expect(Appointment::count())->toBe(1);
});

it('rejects a booking when Google recaptcha verification fails', function () {
    Http::fake([
        'https://www.google.com/recaptcha/api/siteverify' => Http::response([
            'success' => false,
            'error-codes' => ['invalid-input-response'],
        ]),
    ]);
    config()->set('appointments.booking.captcha_driver', 'recaptcha');
    config()->set('services.recaptcha.site_key', 'test-site-key');
    config()->set('services.recaptcha.secret_key', 'test-secret-key');

    $appointmentDate = now()->next('Sunday')->toDateString();

    $this->from(route('appointments.book'))
        ->post(route('appointments.store'), [
            'full_name' => 'Unverified Visitor',
            'phone' => '9800008888',
            'email' => 'unverified@example.com',
            'department_id' => $this->department->id,
            'appointment_date' => $appointmentDate,
            'appointment_time' => '09:00',
            'purpose' => 'Rejected public booking',
            'agenda' => 'Reject an invalid reCAPTCHA token.',
            'g-recaptcha-response' => 'invalid-token',
            'privacy_acknowledged' => '1',
        ])
        ->assertRedirect(route('appointments.book'))
        ->assertSessionHasErrors('g-recaptcha-response');

    expect(Appointment::count())->toBe(0);
});

it('limits successful public bookings from the same phone number', function () {
    Mail::fake();
    config()->set('appointments.booking.rate_limits.per_phone_per_day', 1);

    $appointmentDate = now()->next('Sunday')->toDateString();
    $this->get(route('appointments.book'));
    $firstCaptcha = appointmentBookingCaptchaPayload();

    $firstBooking = [
        'full_name' => 'Limited Visitor',
        'phone' => '9800005555',
        'email' => 'limited@example.com',
        'department_id' => $this->department->id,
        'appointment_date' => $appointmentDate,
        'appointment_time' => '09:00',
        'purpose' => 'First booking',
        'agenda' => 'First valid appointment request.',
        ...$firstCaptcha,
    ];

    $this->post(route('appointments.store'), $firstBooking)->assertRedirect();

    $this->get(route('appointments.book'));
    $secondCaptcha = appointmentBookingCaptchaPayload();

    $this->from(route('appointments.book'))
        ->post(route('appointments.store'), [
            ...$firstBooking,
            'appointment_time' => '09:30',
            ...$secondCaptcha,
        ])
        ->assertRedirect(route('appointments.book'))
        ->assertSessionHasErrors('phone');

    expect(Appointment::count())->toBe(1);
});

it('limits rapid public booking attempts from one ip address', function () {
    config()->set('appointments.booking.rate_limits.per_minute', 2);
    config()->set('appointments.booking.rate_limits.per_hour', 20);

    $this->post(route('appointments.store'));
    $this->post(route('appointments.store'));

    $this->post(route('appointments.store'))
        ->assertRedirect(route('appointments.book'))
        ->assertSessionHasErrors('booking')
        ->assertHeader('Retry-After');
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

it('returns generated reschedule slots while excluding the current appointment', function () {
    $visitor = Visitor::create([
        'full_name' => 'Slot Review Visitor',
        'phone' => '9800005555',
        'email' => 'slot-review@example.com',
    ]);
    $otherVisitor = Visitor::create([
        'full_name' => 'Other Slot Visitor',
        'phone' => '9800006666',
        'email' => 'other-slot@example.com',
    ]);
    $appointmentDate = now()->next('Sunday')->toDateString();

    $appointment = Appointment::create([
        'visitor_id' => $visitor->id,
        'department_id' => $this->department->id,
        'appointment_date' => $appointmentDate,
        'appointment_time' => '09:00',
        'purpose' => 'Review available times',
        'agenda' => 'Choose a revised schedule',
        'status' => 'pending',
        'approval_token' => 'reschedule-slot-token',
    ]);

    Appointment::create([
        'visitor_id' => $otherVisitor->id,
        'department_id' => $this->department->id,
        'appointment_date' => $appointmentDate,
        'appointment_time' => '09:30',
        'purpose' => 'Existing appointment',
        'agenda' => 'Keep this slot occupied',
        'status' => 'pending',
    ]);

    $slotsUrl = URL::temporarySignedRoute(
        'officer.reschedule.slots',
        now()->addDay(),
        ['appointment' => $appointment, 'token' => 'reschedule-slot-token']
    );

    $response = $this->postJson($slotsUrl, ['date' => $appointmentDate]);
    $response->assertOk();

    $slots = collect($response->json('slots'));

    expect($slots->firstWhere('time', '09:00'))
        ->current->toBeTrue()
        ->available->toBeTrue()
        ->and($slots->firstWhere('time', '09:30')['available'])->toBeFalse()
        ->and($slots->firstWhere('time', '10:00')['available'])->toBeTrue();
});

it('allows an officer to reschedule through a one-time signed review link', function () {
    Mail::fake();

    $visitor = Visitor::create([
        'full_name' => 'Reschedule Visitor',
        'phone' => '9800008888',
        'email' => 'reschedule@example.com',
    ]);
    $appointmentDate = now()->next('Sunday')->toDateString();

    $appointment = Appointment::create([
        'visitor_id' => $visitor->id,
        'department_id' => $this->department->id,
        'appointment_date' => $appointmentDate,
        'appointment_time' => '09:00',
        'purpose' => 'Officer reschedule test',
        'agenda' => 'Move to an available time',
        'status' => 'pending',
        'approval_token' => 'officer-reschedule-token',
    ]);

    $rescheduleUrl = URL::temporarySignedRoute(
        'officer.reschedule',
        now()->addDay(),
        ['appointment' => $appointment, 'token' => 'officer-reschedule-token']
    );

    $this->post($rescheduleUrl, [
        'appointment_date' => $appointmentDate,
        'appointment_time' => '10:00',
        'reason' => 'The officer is unavailable at the original time.',
    ])->assertOk()->assertSee('Appointment Rescheduled');

    $appointment->refresh();

    expect($appointment->status)->toBe('rescheduled')
        ->and(Carbon\Carbon::parse($appointment->appointment_time)->format('H:i'))->toBe('10:00')
        ->and($appointment->approval_token)->toBeNull()
        ->and($appointment->officer_reviewed_at)->not->toBeNull()
        ->and($appointment->activities()->where('action', 'rescheduled')->exists())->toBeTrue();

    $this->post($rescheduleUrl, [
        'appointment_date' => $appointmentDate,
        'appointment_time' => '10:30',
        'reason' => 'Trying to reuse the same review link.',
    ])->assertForbidden();
});

it('reschedules from the dashboard using only generated department slots', function () {
    Mail::fake();

    $admin = User::factory()->create(['email_verified_at' => now()]);
    $admin->assignRole($this->adminRole);
    $visitor = Visitor::create([
        'full_name' => 'Dashboard Reschedule Visitor',
        'phone' => '9800009999',
        'email' => 'dashboard-reschedule@example.com',
    ]);
    $appointmentDate = now()->next('Sunday')->toDateString();

    $appointment = Appointment::create([
        'visitor_id' => $visitor->id,
        'department_id' => $this->department->id,
        'appointment_date' => $appointmentDate,
        'appointment_time' => '09:00',
        'purpose' => 'Dashboard reschedule test',
        'agenda' => 'Use department generated slots',
        'status' => 'confirmed',
        'confirmed_at' => now(),
    ]);

    $this->actingAs($admin)
        ->getJson(route('admin.appointments.reschedule.slots', [
            'appointment' => $appointment,
            'date' => $appointmentDate,
        ]))
        ->assertOk()
        ->assertJsonPath('slots.2.time', '10:00')
        ->assertJsonPath('slots.2.available', true);

    $this->actingAs($admin)->post(route('admin.appointments.reschedule.store', $appointment), [
        'appointment_date' => $appointmentDate,
        'appointment_time' => '10:00',
        'reason' => 'The confirmed time is no longer available.',
    ])->assertSessionHas('success');

    $appointment->refresh();

    expect($appointment->status)->toBe('rescheduled')
        ->and(Carbon\Carbon::parse($appointment->appointment_time)->format('H:i'))->toBe('10:00')
        ->and($appointment->confirmed_at)->toBeNull();
});

it('rejects a reschedule when the date and time have not changed', function () {
    $admin = User::factory()->create(['email_verified_at' => now()]);
    $admin->assignRole($this->adminRole);
    $visitor = Visitor::create([
        'full_name' => 'Unchanged Schedule Visitor',
        'phone' => '9800011111',
        'email' => 'unchanged@example.com',
    ]);
    $appointmentDate = now()->next('Sunday')->toDateString();

    $appointment = Appointment::create([
        'visitor_id' => $visitor->id,
        'department_id' => $this->department->id,
        'appointment_date' => $appointmentDate,
        'appointment_time' => '09:00',
        'purpose' => 'Unchanged schedule test',
        'agenda' => 'Require a genuinely new schedule',
        'status' => 'pending',
    ]);

    $this->actingAs($admin)
        ->from(route('admin.appointments.reschedule', $appointment))
        ->post(route('admin.appointments.reschedule.store', $appointment), [
            'appointment_date' => $appointmentDate,
            'appointment_time' => '09:00',
            'reason' => 'No actual schedule change.',
        ])
        ->assertSessionHasErrors('appointment_time');

    expect($appointment->fresh()->status)->toBe('pending');
});

it('resets officer review state when a rescheduled appointment is assigned again', function () {
    Mail::fake();

    Role::firstOrCreate(['name' => 'staff', 'guard_name' => 'web'])
        ->syncPermissions(['view appointments']);

    $admin = User::factory()->create(['email_verified_at' => now()]);
    $admin->assignRole($this->adminRole);
    $officer = User::factory()->create([
        'department_id' => $this->department->id,
        'email_verified_at' => now(),
    ]);
    $officer->assignRole('staff');
    $visitor = Visitor::create([
        'full_name' => 'Reassignment Visitor',
        'phone' => '9800012222',
        'email' => 'reassignment@example.com',
    ]);

    $appointment = Appointment::create([
        'visitor_id' => $visitor->id,
        'department_id' => $this->department->id,
        'appointment_date' => now()->next('Sunday')->toDateString(),
        'appointment_time' => '10:00',
        'purpose' => 'Reassignment review test',
        'agenda' => 'Issue a fresh secure review link',
        'status' => 'rescheduled',
        'officer_reviewed_at' => now(),
    ]);

    $this->actingAs($admin)->post(route('admin.appointments.assign.store', $appointment), [
        'user_id' => $officer->id,
        'remarks' => 'Please review the revised schedule.',
    ])->assertSessionHas('success');

    $appointment->refresh();

    expect($appointment->user_id)->toBe($officer->id)
        ->and($appointment->approval_token)->not->toBeNull()
        ->and($appointment->officer_reviewed_at)->toBeNull();
});
