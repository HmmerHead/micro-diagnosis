<?php

namespace App\Modules\Pacient\Http;

use App\Modules\Pacient\Http\Requests\StorePacientRequest;
use App\Modules\Pacient\Http\Requests\UpdatePacientRequest;
use App\Modules\Pacient\Models\Pacient;
use Dedoc\Scramble\Attributes\Endpoint;
use Dedoc\Scramble\Attributes\Group;
use Dedoc\Scramble\Attributes\Response as ScrambleResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

#[Group(name: 'Pacients', description: 'Operações de cadastro e consulta de pacientes.')]
class PacientController
{
    #[Endpoint(operationId: 'pacients.list', title: 'Listar pacientes')]
    public function index(): JsonResponse
    {
        return response()->json(Pacient::query()->orderBy('id')->get());
    }

    #[Endpoint(operationId: 'pacients.create', title: 'Cadastrar paciente')]
    #[ScrambleResponse(status: 422, description: 'Dados inválidos ou incompletos.')]
    public function store(StorePacientRequest $request): JsonResponse
    {
        $pacient = Pacient::query()->create($request->validated());

        return response()->json($pacient, Response::HTTP_CREATED);
    }

    #[Endpoint(operationId: 'pacients.show', title: 'Consultar paciente')]
    #[ScrambleResponse(status: 404, description: 'Paciente não encontrado.')]
    public function show(Pacient $pacient): JsonResponse
    {
        return response()->json($pacient);
    }

    #[Endpoint(operationId: 'pacients.update', title: 'Atualizar paciente')]
    #[ScrambleResponse(status: 422, description: 'Dados inválidos.')]
    #[ScrambleResponse(status: 404, description: 'Paciente não encontrado.')]
    public function update(UpdatePacientRequest $request, Pacient $pacient): JsonResponse
    {
        $pacient->update($request->validated());

        return response()->json($pacient->refresh());
    }

    #[Endpoint(operationId: 'pacients.delete', title: 'Excluir paciente')]
    #[ScrambleResponse(status: 204, description: 'Paciente excluído.', mediaType: 'application/json')]
    #[ScrambleResponse(status: 404, description: 'Paciente não encontrado.')]
    public function destroy(Pacient $pacient): Response
    {
        $pacient->delete();

        return response()->noContent();
    }
}
