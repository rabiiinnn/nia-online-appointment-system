<?php

it('redirects the public homepage to appointment booking', function () {
    $response = $this->get('/');

    $response->assertRedirect('/appointment/book');
});
