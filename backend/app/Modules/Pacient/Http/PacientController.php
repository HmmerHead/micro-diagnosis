<?php

namespace App\Modules\Pacient\Http;

use App\Modules\Pacient\Http\Requests\StorePacientRequest;
use App\Modules\Pacient\Http\Requests\UpdatePacientRequest;
use App\Modules\Pacient\Models\Pacient;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class PacientController
{
    public function index(): JsonResponse
    {
        return response()->json(Pacient::query()->orderBy('id')->get());
    }

    public function store(StorePacientRequest $request): JsonResponse
    {
        $pacient = Pacient::query()->create($request->validated());

        return response()->json($pacient, Response::HTTP_CREATED);
    }

    public function show(Pacient $pacient): JsonResponse
    {
        return response()->json($pacient);
    }

    public function update(UpdatePacientRequest $request, Pacient $pacient): JsonResponse
    {
        $pacient->update($request->validated());

        return response()->json($pacient->refresh());
    }

    public function destroy(Pacient $pacient): Response
    {
        $pacient->delete();

        return response()->noContent();
    }
}
