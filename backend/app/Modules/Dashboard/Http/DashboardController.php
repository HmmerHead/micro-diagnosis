<?php

namespace App\Modules\Dashboard\Http;

use App\Models\User;
use App\Modules\Pacient\Enums\PacientTipo;
use App\Modules\Pacient\Models\Pacient;
use Dedoc\Scramble\Attributes\Endpoint;
use Dedoc\Scramble\Attributes\Group;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

#[Group(name: 'Dashboard', description: 'Resumo dos pacientes do médico autenticado.')]
class DashboardController
{
    #[Endpoint(
        operationId: 'dashboard.show',
        title: 'Consultar dashboard',
        description: 'Retorna o total de pacientes, o ranking dos tipos por quantidade de pacientes e os pacientes ordenados do maior para o menor tipo.',
    )]
    public function show(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $pacients = $user->doctor()->firstOrFail()->pacients()->get();

        return response()->json([
            'total' => $pacients->count(),
            'ranking_por_tipo' => $this->rankingByTipo($pacients),
            'pacientes' => $this->pacientsByTipo($pacients)->values(),
        ]);
    }

    /**
     * @param  Collection<int, Pacient>  $pacients
     * @return Collection<int, array{tipo: string, label: string, total: int, posicao: int}>
     */
    private function rankingByTipo(Collection $pacients): Collection
    {
        $counts = $pacients->countBy(fn (Pacient $pacient): string => $pacient->tipo->value);

        return collect(PacientTipo::cases())
            ->map(fn (PacientTipo $tipo): array => [
                'tipo' => $tipo->value,
                'label' => $tipo->label(),
                'total' => $counts->get($tipo->value, 0),
                'weight' => $tipo->weight(),
            ])
            ->sortBy([['total', 'desc'], ['weight', 'desc']])
            ->values()
            ->map(fn (array $item, int $index): array => [
                'tipo' => $item['tipo'],
                'label' => $item['label'],
                'total' => $item['total'],
                'posicao' => $index + 1,
            ]);
    }

    /**
     * @param  Collection<int, Pacient>  $pacients
     * @return Collection<int, Pacient>
     */
    private function pacientsByTipo(Collection $pacients): Collection
    {
        return $pacients->sortBy([
            fn (Pacient $a, Pacient $b): int => $b->tipo->weight() <=> $a->tipo->weight(),
            fn (Pacient $a, Pacient $b): int => strcmp($a->name, $b->name),
        ]);
    }
}
