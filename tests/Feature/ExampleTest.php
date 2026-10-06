<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * The dashboard is behind auth/active/terms, so a guest is sent to the login page
     * rather than served the application shell.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $this->get('/')->assertRedirect(route('auth.login'));

        $this->get(route('auth.login'))->assertOk();
    }
}
