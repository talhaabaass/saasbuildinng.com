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
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
    }

    public function test_admin_api_requires_authentication(): void
    {
        $this->getJson('/api/admin/me')
            ->assertUnauthorized();

        $this->get('/api/admin/me')
            ->assertUnauthorized();
    }
}
