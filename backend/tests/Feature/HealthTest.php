<?php

namespace Tests\Feature;

use Dedoc\Scramble\Http\Middleware\RestrictedDocsAccess;
use Tests\TestCase;

class HealthTest extends TestCase
{
    public function test_openapi_document_contains_public_v1_routes(): void
    {
        $this->withoutMiddleware(RestrictedDocsAccess::class);

        $this->getJson('/docs/api.json')
            ->assertOk()
            ->assertJsonPath('openapi', '3.1.2')
            ->assertJsonPath('paths./health.get.operationId', 'health.check')
            ->assertJsonPath('paths./auth/csrf.get.operationId', 'auth.csrf')
            ->assertJsonPath('paths./auth/login.post.operationId', 'auth.login')
            ->assertJsonPath('paths./auth/user.get.operationId', 'auth.user')
            ->assertJsonPath('paths./auth/logout.post.operationId', 'auth.logout')
            ->assertJsonPath('paths./pacients.get.operationId', 'pacients.list')
            ->assertJsonPath('paths./dashboard.get.operationId', 'dashboard.show')
            ->assertJsonPath('paths./pacients.get.parameters.0.name', 'page')
            ->assertJsonPath('paths./pacients.get.parameters.1.name', 'per_page')
            ->assertJsonCount(2, 'paths./dashboard.get.parameters')
            ->assertJsonPath('paths./dashboard.get.parameters.0.name', 'name')
            ->assertJsonPath('paths./dashboard.get.parameters.1.name', 'tipos')
            ->assertJsonPath('paths./pacients.post.operationId', 'pacients.create')
            ->assertJsonPath('paths./pacients/{pacient}.delete.operationId', 'pacients.delete')
            ->assertJsonPath('paths./pacient-tipos.get.operationId', 'pacient-types.list')
            ->assertJsonPath(
                'paths./patients/{pacient}/tipo-avaliacoes.post.operationId',
                'pacient-evaluations.create',
            )
            ->assertJsonPath(
                'paths./patients/{pacient}/tipo-avaliacoes/{avaliacao}/correcoes.post.operationId',
                'pacient-evaluations.correct',
            )
            ->assertJsonStructure(['paths' => ['/pacients/{pacient}' => [
                'delete' => ['responses' => ['204', '401', '403', '404']],
            ]]]);
    }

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
