<?php

namespace App\Modules\Pacient\Http;

use App\Modules\Pacient\Application\AuthenticatedDoctor;
use App\Modules\Pacient\Application\PacientTipoAvaliacaoUseCase;
use App\Modules\Pacient\Http\Requests\CorrectPacientTipoAvaliacaoRequest;
use App\Modules\Pacient\Http\Requests\StorePacientTipoAvaliacaoRequest;
use App\Modules\Pacient\Models\Pacient;
use App\Modules\Pacient\Models\PacientTipoAvaliacao;
use App\Modules\Pagination\Contracts\PaginatesResults;
use App\Modules\Pagination\Http\Requests\PaginationRequest;
use Dedoc\Scramble\Attributes\Endpoint;
use Dedoc\Scramble\Attributes\Group;
use Dedoc\Scramble\Attributes\Response as ScrambleResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

#[Group(name: 'Pacient evaluations', description: 'Avaliações combinadas e correções por paciente.')]
class PacientTipoAvaliacaoController
{
    public function __construct(
        private readonly PaginatesResults $paginator,
        private readonly PacientTipoAvaliacaoUseCase $useCase,
        private readonly AuthenticatedDoctor $authenticatedDoctor,
    ) {}

    #[Endpoint(operationId: 'pacient-evaluations.list', title: 'Listar avaliações do paciente')]
    public function index(PaginationRequest $request, Pacient $pacient): JsonResponse
    {
        $this->ensureOwnership($request, $pacient);
        $page = $this->paginator->paginateQuery(
            $pacient->tipoAvaliacoes()
                ->with('latestRevisao.opcoes')
                ->orderByLatestEvaluatedAt()
                ->getQuery(),
            $request->pagination(),
        );
        $response = [
            'data' => array_map(
                fn (PacientTipoAvaliacao $avaliacao): array => $this->useCase->summary($avaliacao),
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

    #[Endpoint(operationId: 'pacient-evaluations.show', title: 'Consultar avaliação do paciente')]
    public function show(Request $request, Pacient $pacient, PacientTipoAvaliacao $avaliacao): JsonResponse
    {
        $this->ensureAvaliacaoOwnership($request, $pacient, $avaliacao);

        return response()->json($this->useCase->detail($avaliacao));
    }

    #[Endpoint(operationId: 'pacient-evaluations.create', title: 'Registrar nova avaliação')]
    #[ScrambleResponse(status: 422, description: 'Combinação ou dados inválidos.')]
    public function store(
        StorePacientTipoAvaliacaoRequest $request,
        Pacient $pacient,
    ): JsonResponse {
        $this->ensureOwnership($request, $pacient);

        /** @var array{evaluated_at: string, observation?: string|null, tipos: list<array{tipo: string, opcao: string}>} $attributes */
        $attributes = $request->validated();
        $avaliacao = $this->useCase->create(
            $pacient,
            $this->authenticatedDoctor->from($request),
            $attributes,
        );

        return response()->json(
            $avaliacao,
            Response::HTTP_CREATED,
        );
    }

    #[Endpoint(operationId: 'pacient-evaluations.correct', title: 'Corrigir avaliação')]
    #[ScrambleResponse(status: 422, description: 'Correção inválida ou sem alteração.')]
    public function correct(
        CorrectPacientTipoAvaliacaoRequest $request,
        Pacient $pacient,
        PacientTipoAvaliacao $avaliacao,
    ): JsonResponse {
        $this->ensureAvaliacaoOwnership($request, $pacient, $avaliacao);

        /** @var array{
         *     evaluated_at: string,
         *     observation?: string|null,
         *     expected_revision: int,
         *     correction_reason: string,
         *     tipos: list<array{tipo: string, opcao: string}>
         * } $attributes
         */
        $attributes = $request->validated();
        $avaliacao = $this->useCase->correct(
            $avaliacao,
            $this->authenticatedDoctor->from($request),
            $attributes,
        );

        return response()->json($avaliacao);
    }

    private function ensureOwnership(Request $request, Pacient $pacient): void
    {
        abort_unless(
            $this->authenticatedDoctor->from($request)->pacients()->whereKey($pacient->getKey())->exists(),
            Response::HTTP_NOT_FOUND,
        );
    }

    private function ensureAvaliacaoOwnership(
        Request $request,
        Pacient $pacient,
        PacientTipoAvaliacao $avaliacao,
    ): void {
        $this->ensureOwnership($request, $pacient);
        abort_unless(
            $avaliacao->pacient_id === $pacient->id,
            Response::HTTP_NOT_FOUND,
        );
    }
}
