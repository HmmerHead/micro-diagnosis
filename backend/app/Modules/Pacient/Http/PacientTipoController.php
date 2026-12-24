<?php

namespace App\Modules\Pacient\Http;

use App\Modules\Pacient\Models\PacientTipo;
use Dedoc\Scramble\Attributes\Endpoint;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;

#[Group(name: 'Pacient types', description: 'Configuração dinâmica dos tipos usados nas avaliações.')]
class PacientTipoController
{
    #[Endpoint(operationId: 'pacient-types.list', title: 'Listar tipos de avaliação')]
    public function index(): JsonResponse
    {
        $tipos = PacientTipo::query()
            ->where('is_active', true)
            ->with(['opcoes' => fn ($query) => $query
                ->where('is_active', true)
                ->orderBy('position')])
            ->orderBy('position')
            ->get()
            ->map(fn (PacientTipo $tipo): array => [
                'code' => $tipo->code,
                'label' => $tipo->label,
                'opcoes' => $tipo->opcoes
                    ->map(fn ($opcao): array => [
                        'code' => $opcao->code,
                        'label' => $opcao->label,
                    ])
                    ->values(),
            ])
            ->values();

        return response()->json($tipos);
    }
}
