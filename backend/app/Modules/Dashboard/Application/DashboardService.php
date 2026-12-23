<?php

namespace App\Modules\Dashboard\Application;

use App\Modules\Doctor\Models\Doctor;
use App\Modules\Pacient\Enums\PacientTipo;
use App\Modules\Pacient\Models\Pacient;
use App\Modules\Pagination\Contracts\PaginatesResults;
use App\Modules\Pagination\Domain\Pagination;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

final readonly class DashboardService
{
    public function __construct(private PaginatesResults $paginator) {}

    /**
     * @return array{
     *     total: int,
     *     ranking_por_tipo: Collection<int, array{tipo: string, label: string, total: int, posicao: int}>,
     *     pacientes: LengthAwarePaginator<int, Pacient>
     * }
     */
    public function forDoctor(Doctor $doctor, Pagination $pagination): array
    {
        $counts = $this->patientCounts($doctor);

        return [
            'total' => $counts->sum(),
            'ranking_por_tipo' => $this->rankingByTipo($counts),
            'pacientes' => $this->paginator->paginateQuery(
                $this->pacientsByTipo($doctor),
                $pagination,
            ),
        ];
    }

    /**
     * @return Collection<string, int>
     */
    private function patientCounts(Doctor $doctor): Collection
    {
        /** @var Collection<string, int> $counts */
        $counts = $doctor->pacients()
            ->selectRaw('tipo, COUNT(*) as total')
            ->groupBy('tipo')
            ->pluck('total', 'tipo')
            ->map(fn (mixed $count): int => (int) $count);

        return $counts;
    }

    /**
     * @param  Collection<string, int>  $counts
     * @return Collection<int, array{tipo: string, label: string, total: int, posicao: int}>
     */
    private function rankingByTipo(Collection $counts): Collection
    {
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
     * @return Builder<Pacient>
     */
    private function pacientsByTipo(Doctor $doctor): Builder
    {
        $bindings = [];
        $conditions = [];

        foreach (PacientTipo::cases() as $tipo) {
            $conditions[] = 'WHEN ? THEN ?';
            $bindings[] = $tipo->value;
            $bindings[] = $tipo->weight();
        }

        return $doctor->pacients()
            ->getQuery()
            ->orderByRaw('CASE tipo '.implode(' ', $conditions).' END DESC', $bindings)
            ->orderBy('name')
            ->orderBy('id');
    }
}
