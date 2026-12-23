<?php

namespace App\Modules\Pacient\Http;

use App\Models\User;
use App\Modules\Doctor\Models\Doctor;
use App\Modules\Pacient\Http\Requests\StorePacientRequest;
use App\Modules\Pacient\Http\Requests\UpdatePacientRequest;
use App\Modules\Pacient\Models\Pacient;
use App\Modules\Pagination\Contracts\PaginatesResults;
use App\Modules\Pagination\Http\Requests\PaginationRequest;
use App\Modules\Pagination\Domain\Pagination;
use Dedoc\Scramble\Attributes\Endpoint;
use Dedoc\Scramble\Attributes\Group;
use Dedoc\Scramble\Attributes\Response as ScrambleResponse;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

#[Group(name: 'Pacients', description: 'Operações de cadastro e consulta dos pacientes do médico autenticado.')]
class PacientController
{
    public function __construct(private readonly PaginatesResults $paginator) {}

    #[Endpoint(operationId: 'pacients.list', title: 'Listar pacientes')]
    public function index(PaginationRequest $request): JsonResponse
    {
        $query = $this->doctorPacients($request)->orderBy('id')->getQuery();

        return response()->json(
            $this->paginator->paginateQuery(
                $query,
                new Pagination(
                    page: $request->pagination()->page,
                    perPage: 10,
                ),
            ),
        );
    }

    #[Endpoint(operationId: 'pacients.create', title: 'Cadastrar paciente')]
    #[ScrambleResponse(status: 422, description: 'Dados inválidos ou incompletos.')]
    public function store(StorePacientRequest $request): JsonResponse
    {
        $pacient = $this->doctorPacients($request)->create($request->validated());

        return response()->json($pacient->refresh(), Response::HTTP_CREATED);
    }

    #[Endpoint(operationId: 'pacients.show', title: 'Consultar paciente')]
    #[ScrambleResponse(status: 404, description: 'Paciente não encontrado.')]
    public function show(Request $request, Pacient $pacient): JsonResponse
    {
        $this->ensureOwnership($request, $pacient);

        return response()->json($pacient);
    }

    #[Endpoint(operationId: 'pacients.update', title: 'Atualizar paciente')]
    #[ScrambleResponse(status: 422, description: 'Dados inválidos.')]
    #[ScrambleResponse(status: 404, description: 'Paciente não encontrado.')]
    public function update(UpdatePacientRequest $request, Pacient $pacient): JsonResponse
    {
        $this->ensureOwnership($request, $pacient);
        $pacient->update($request->validated());

        return response()->json($pacient->refresh());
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

    /** @return HasMany<Pacient, Doctor> */
    private function doctorPacients(Request $request): HasMany
    {
        /** @var User $user */
        $user = $request->user();

        return $user->doctor()->firstOrFail()->pacients();
    }

    private function ensureOwnership(Request $request, Pacient $pacient): void
    {
        abort_unless($this->doctorPacients($request)->whereKey($pacient->getKey())->exists(), Response::HTTP_NOT_FOUND);
    }
}
