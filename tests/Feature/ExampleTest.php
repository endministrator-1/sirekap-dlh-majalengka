<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A basic test example.
     */
    public function test_home_page_displays_admin_login(): void
    {
        $response = $this->get('/');

        $response->assertOk()
            ->assertSee('Login Admin DLH Majalengka')
            ->assertSee(route('login.post'))
            ->assertSee(route('register'))
            ->assertCookie(config('session.cookie'));
    }
}
