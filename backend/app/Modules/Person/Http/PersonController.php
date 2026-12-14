<?php

namespace App\Modules\Person\Http;

use App\Modules\Person\Http\Requests\StorePersonRequest;
use App\Modules\Person\Http\Requests\UpdatePersonRequest;
use App\Modules\Person\Models\Person;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class PersonController
{
    public function index(): JsonResponse
    {
        return response()->json(Person::query()->orderBy('id')->get());
    }

    public function store(StorePersonRequest $request): JsonResponse
    {
        $person = Person::query()->create($request->validated());

        return response()->json($person, Response::HTTP_CREATED);
    }

    public function show(Person $person): JsonResponse
    {
        return response()->json($person);
    }

    public function update(UpdatePersonRequest $request, Person $person): JsonResponse
    {
        $person->update($request->validated());

        return response()->json($person->refresh());
    }

    public function destroy(Person $person): Response
    {
        $person->delete();

        return response()->noContent();
    }
}
