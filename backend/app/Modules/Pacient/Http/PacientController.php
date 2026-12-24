<?php

namespace App\Modules\Pacient\Http;

use App\Modules\Pacient\Application\AuthenticatedDoctor;
use App\Modules\Pacient\Application\PacientCreator;
use App\Modules\Pacient\Application\PacientPresenter;
use App\Modules\Pacient\Http\Requests\ListPacientsRequest;
use App\Modules\Pacient\Http\Requests\StorePacientRequest;
use App\Modules\Pacient\Http\Requests\UpdatePacientRequest;
use App\Modules\Pacient\Models\Pacient;
use App\Modules\Pagination\Contracts\PaginatesResults;
use Dedoc\Scramble\Attributes\Endpoint;
use Dedoc\Scramble\Attributes\Group;
use Dedoc\Scramble\Attributes\Response as ScrambleResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

#[Group(name: 'Pacients', description: 'Operações de cadastro e consulta dos pacientes do médico autenticado.')]
class PacientController
{
    public function __construct(
        private readonly PaginatesResults $paginator,
        private readonly PacientCreator $pacientCreator,
        private readonly PacientPresenter $pacientPresenter,
        private readonly AuthenticatedDoctor $authenticatedDoctor,
    ) {}

    #[Endpoint(operationId: 'pacients.list', title: 'Listar pacientes')]
    public function index(ListPacientsRequest $request): JsonResponse
    {
        $query = $request->filters()->apply(
            $this->authenticatedDoctor->pacients($request)
                ->with('latestTipoAvaliacao.latestRevisao.opcoes')
                ->getQuery(),
        )->orderBy('id');

        $page = $this->paginator->paginateQuery(
            $query,
            $request->pagination(defaultPerPage: 10),
        );
        $response = [
            'data' => array_map(
                fn (Pacient $pacient): array => $this->pacientPresenter->present($pacient),
                $page->items(),
            ),
            'current_page' => $page->currentPage(),
            'last_page' => $page->lastPage(),
            'per_page' => $page->perPage(),
            'total' => $page->total(),
            'next_page_url' => $page->nextPageUrl(),
            'prev_page_url' => $page->previousPageUrl(),
        ];

        return response()->json($response);
    }

    #[Endpoint(operationId: 'pacients.create', title: 'Cadastrar paciente')]
    #[ScrambleResponse(status: 422, description: 'Dados inválidos ou incompletos.')]
    public function store(StorePacientRequest $request): JsonResponse
    {
        /** @var array{
         *     name: string,
         *     age: int,
         *     observation?: string|null,
         *     avaliacao: array{
         *         evaluated_at: string,
         *         observation?: string|null,
         *         tipos: list<array{tipo: string, opcao: string}>
         *     }
         * } $attributes
         */
        $attributes = $request->validated();
        $pacient = $this->pacientCreator->create(
            $this->authenticatedDoctor->from($request),
            $attributes,
        );

        return response()->json($this->pacientPresenter->present($pacient), Response::HTTP_CREATED);
    }

    #[Endpoint(operationId: 'pacients.show', title: 'Consultar paciente')]
    #[ScrambleResponse(status: 404, description: 'Paciente não encontrado.')]
    public function show(Request $request, Pacient $pacient): JsonResponse
    {
        $this->ensureOwnership($request, $pacient);

        return response()->json(
            $this->pacientPresenter->present(
                $pacient->load('latestTipoAvaliacao.latestRevisao.opcoes'),
            ),
        );
    }

    #[Endpoint(operationId: 'pacients.update', title: 'Atualizar paciente')]
    #[ScrambleResponse(status: 422, description: 'Dados inválidos.')]
    #[ScrambleResponse(status: 404, description: 'Paciente não encontrado.')]
    public function update(UpdatePacientRequest $request, Pacient $pacient): JsonResponse
    {
        $this->ensureOwnership($request, $pacient);
        $pacient->update($request->validated());

        return response()->json(
            $this->pacientPresenter->present(
                $pacient->load('latestTipoAvaliacao.latestRevisao.opcoes'),
            ),
        );
    }

    #[Endpoint(operationId: 'pacients.delete', title: 'Excluir paciente')]
    #[ScrambleResponse(status: 204, description: 'Paciente excluído.', mediaType: 'application/json')]
    #[ScrambleResponse(status: 404, description: 'Paciente não encontrado.')]
    public function destroy(Request $request, Pacient $pacient): Response
    {
        $this->ensureOwnership($request, $pacient);
        $pacient->delete();

        return response()->noContent();
    }

    private function ensureOwnership(Request $request, Pacient $pacient): void
    {
        abort_unless(
            $this->authenticatedDoctor->pacients($request)->whereKey($pacient->getKey())->exists(),
            Response::HTTP_NOT_FOUND,
        );
    }
}
