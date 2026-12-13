<?php

namespace Tests\Feature;

use Tests\TestCase;

class HealthTest extends TestCase
{
    public function test_health_endpoint_returns_json_without_a_database(): void
    {
        $this->getJson('/api/v1/health')
            ->assertOk()
            ->assertExactJson(['status' => 'ok']);
    }

    public function test_cors_preflight_allows_configured_frontend(): void
    {
        config(['cors.allowed_origins' => ['https://frontend.example']]);

        $this->call('OPTIONS', '/api/v1/health', server: [
            'HTTP_ORIGIN' => 'https://frontend.example',
            'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'GET',
        ])->assertNoContent()->assertHeader('Access-Control-Allow-Origin', 'https://frontend.example');
    }

    public function test_cors_does_not_allow_unconfigured_origin(): void
    {
        config(['cors.allowed_origins' => ['https://frontend.example']]);

        $this->call('GET', '/api/v1/health', server: [
            'HTTP_ORIGIN' => 'https://untrusted.example',
        ])->assertOk()->assertHeader('Access-Control-Allow-Origin', 'https://frontend.example');
    }
}
