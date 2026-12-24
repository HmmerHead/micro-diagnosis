<?php

namespace App\Modules\Pacient\Http;

use App\Models\User;
use App\Modules\Doctor\Models\Doctor;
use App\Modules\Pacient\Http\Requests\ListPacientsRequest;
use App\Modules\Pacient\Http\Requests\StorePacientRequest;
use App\Modules\Pacient\Http\Requests\UpdatePacientRequest;
use App\Modules\Pacient\Models\Pacient;
use App\Modules\Pacient\Models\PacientTipo;
use App\Modules\Pagination\Contracts\PaginatesResults;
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
    public function index(ListPacientsRequest $request): JsonResponse
    {
        $query = $request->filters()->apply(
            $this->doctorPacients($request)->getQuery(),
        )->orderBy('id');

        return response()->json(
            $this->paginator->paginateQuery(
                $query,
                $request->pagination(defaultPerPage: 10),
            ),
        );
    }

    #[Endpoint(operationId: 'pacients.create', title: 'Cadastrar paciente')]
    #[ScrambleResponse(status: 422, description: 'Dados inválidos ou incompletos.')]
    public function store(StorePacientRequest $request): JsonResponse
    {
        $pacient = $this->doctorPacients($request)->create(
            $this->pacientAttributes($request->validated()),
        );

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
        $pacient->update($this->pacientAttributes($request->validated()));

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

    /**
     * @param  array<string, mixed>  $attributes
     * @return array<string, mixed>
     */
    private function pacientAttributes(array $attributes): array
    {
        if (! array_key_exists('tipo', $attributes)) {
            return $attributes;
        }

        /** @var string $tipo */
        $tipo = $attributes['tipo'];
        unset($attributes['tipo']);

        $attributes['pacient_tipo_id'] = PacientTipo::query()
            ->where('value', $tipo)
            ->firstOrFail()
            ->getKey();

        return $attributes;
    }

    private function ensureOwnership(Request $request, Pacient $pacient): void
    {
        abort_unless($this->doctorPacients($request)->whereKey($pacient->getKey())->exists(), Response::HTTP_NOT_FOUND);
    }
}
