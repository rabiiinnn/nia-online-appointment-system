<?php

test('public registration is disabled by default', function () {
    $response = $this->get('/register');

    $response->assertNotFound();
});

test('new public users cannot register by default', function () {
    $response = $this->post('/register', [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $this->assertGuest();
    $response->assertNotFound();
});
