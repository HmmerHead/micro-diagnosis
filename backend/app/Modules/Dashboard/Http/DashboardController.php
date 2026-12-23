<?php

namespace App\Modules\Dashboard\Http;

use App\Models\User;
use App\Modules\Dashboard\Application\DashboardService;
use App\Modules\Pacient\Http\Requests\ListPacientsRequest;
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
        description: 'Retorna o total de pacientes, o ranking dos tipos por quantidade de pacientes e os pacientes ordenados do maior para o menor tipo.',
    )]
    public function show(ListPacientsRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return response()->json($this->dashboard->forDoctor(
            $user->doctor()->firstOrFail(),
            $request->pagination(),
            $request->filters(),
        ));
    }
}
