<?php

namespace App\Modules\Dashboard\Http;

use App\Models\User;
use App\Modules\Dashboard\Application\DashboardService;
use Dedoc\Scramble\Attributes\Endpoint;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;

#[Group(name: 'Dashboard', description: 'Resumo dos pacientes do médico autenticado.')]
class DashboardController
{
    public function __construct(private readonly DashboardService $dashboard) {}

    #[Endpoint(
        operationId: 'dashboard.show',
        title: 'Consultar dashboard',
        description: 'Retorna o total de pacientes e distribuições agrupadas por categoria/opção da combinação vigente.',
    )]
    public function show(DashboardRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $data = $this->dashboard->forDoctor(
            $user->doctor()->firstOrFail(),
            $request->filters(),
        );

        return response()->json($data);
    }
}
