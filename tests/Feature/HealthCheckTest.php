<?php

namespace Tests\Feature;

use Tests\TestCase;

class HealthCheckTest extends TestCase
{
    /**
     * Test that health check endpoint returns ok status.
     */
    public function test_health_check_endpoint_returns_ok(): void
    {
        $response = $this->getJson('/api/health');

        $response->assertStatus(200)
                 ->assertJson(['status' => 'ok'])
                 ->assertJsonStructure(['status', 'timestamp']);
    }

    /**
     * Test that health check returns valid ISO 8601 timestamp.
     */
    public function test_health_check_returns_valid_timestamp(): void
    {
        $response = $this->getJson('/api/health');

        $this->assertIsString($response['timestamp']);
        // Should be parseable as a valid date
        $this->assertNotFalse(strtotime($response['timestamp']));
    }

    /**
     * Test that health check does not require authentication.
     */
    public function test_health_check_does_not_require_authentication(): void
    {
        $response = $this->getJson('/api/health');

        // Should return 200, not 401 Unauthorized
        $response->assertStatus(200);
    }
}
