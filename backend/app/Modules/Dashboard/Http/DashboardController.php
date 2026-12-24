<?php

namespace App\Modules\Dashboard\Http;

use App\Models\User;
use App\Modules\Dashboard\Application\DashboardService;
use App\Modules\Pacient\Application\PacientPresenter;
use App\Modules\Pacient\Http\Requests\ListPacientsRequest;
use Dedoc\Scramble\Attributes\Endpoint;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;

#[Group(name: 'Dashboard', description: 'Resumo dos pacientes do médico autenticado.')]
class DashboardController
{
    public function __construct(
        private readonly DashboardService $dashboard,
        private readonly PacientPresenter $pacientPresenter,
    ) {}

    #[Endpoint(
        operationId: 'dashboard.show',
        title: 'Consultar dashboard',
        description: 'Retorna o total de pacientes, distribuições agrupadas por categoria/opção da combinação vigente e a lista paginada de pacientes.',
    )]
    public function show(ListPacientsRequest $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $data = $this->dashboard->forDoctor(
            $user->doctor()->firstOrFail(),
            $request->pagination(),
            $request->filters(),
        );
        $patients = $data['pacientes'];
        $data['pacientes'] = [
            'data' => array_map(
                fn ($pacient): array => $this->pacientPresenter->present($pacient),
                $patients->items(),
            ),
            'current_page' => $patients->currentPage(),
            'last_page' => $patients->lastPage(),
            'per_page' => $patients->perPage(),
            'total' => $patients->total(),
            'next_page_url' => $patients->nextPageUrl(),
            'prev_page_url' => $patients->previousPageUrl(),
        ];

        return response()->json($data);
    }
}
