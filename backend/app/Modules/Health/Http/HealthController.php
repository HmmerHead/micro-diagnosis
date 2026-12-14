<?php

namespace App\Modules\Health\Http;

use Dedoc\Scramble\Attributes\Endpoint;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;

#[Group(name: 'Health', description: 'Operações de disponibilidade da API.')]
final class HealthController
{
    #[Endpoint(
        operationId: 'health.check',
        title: 'Verificar a disponibilidade da API',
        description: 'Retorna o estado do serviço. Não verifica banco de dados ou dependências externas.',
    )]
    public function __invoke(): JsonResponse
    {
        return response()->json(['status' => 'ok']);
    }
}
