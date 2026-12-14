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

#[Group(name: 'People', description: 'Operações de cadastro e consulta de pacientes.')]
class PacientController
{
    #[Endpoint(operationId: 'people.list', title: 'Listar pessoas')]
    public function index(): JsonResponse
    {
        return response()->json(Pacient::query()->orderBy('id')->get());
    }

    #[Endpoint(operationId: 'people.create', title: 'Cadastrar pessoa')]
    #[ScrambleResponse(status: 422, description: 'Dados inválidos ou incompletos.')]
    public function store(StorePacientRequest $request): JsonResponse
    {
        $pacient = Pacient::query()->create($request->validated());

        return response()->json($pacient, Response::HTTP_CREATED);
    }

    #[Endpoint(operationId: 'people.show', title: 'Consultar pessoa')]
    #[ScrambleResponse(status: 404, description: 'Pessoa não encontrada.')]
    public function show(Pacient $pacient): JsonResponse
    {
        return response()->json($pacient);
    }

    #[Endpoint(operationId: 'people.update', title: 'Atualizar pessoa')]
    #[ScrambleResponse(status: 422, description: 'Dados inválidos.')]
    #[ScrambleResponse(status: 404, description: 'Pessoa não encontrada.')]
    public function update(UpdatePacientRequest $request, Pacient $pacient): JsonResponse
    {
        $pacient->update($request->validated());

        return response()->json($pacient->refresh());
    }

    #[Endpoint(operationId: 'people.delete', title: 'Excluir pessoa')]
    #[ScrambleResponse(status: 204, description: 'Pessoa excluída.', mediaType: 'application/json')]
    #[ScrambleResponse(status: 404, description: 'Pessoa não encontrada.')]
    public function destroy(Pacient $pacient): Response
    {
        $pacient->delete();

        return response()->noContent();
    }
}
