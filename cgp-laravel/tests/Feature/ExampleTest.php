<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);

        $response = $this->get('/denuncias');
        $response->assertStatus(200);

        $response = $this->get('/contraloria-escolar');
        $response->assertStatus(200);

        $response = $this->get('/sistema-educativo');
        $response->assertStatus(200);

        $response = $this->get('/organizaciones-poder-popular');
        $response->assertStatus(200);

        $response = $this->get('/administracion-activa');
        $response->assertStatus(200);
    }
}
