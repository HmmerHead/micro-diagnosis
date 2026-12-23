<?php

namespace App\Modules\Dashboard\Application;

use App\Modules\Doctor\Models\Doctor;
use App\Modules\Pacient\Domain\PacientFilters;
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
    public function forDoctor(
        Doctor $doctor,
        Pagination $pagination,
        PacientFilters $filters,
    ): array {
        $query = $filters->apply($doctor->pacients()->getQuery());
        $counts = $this->patientCounts($query);

        return [
            'total' => $counts->sum(),
            'ranking_por_tipo' => $this->rankingByTipo($counts),
            'pacientes' => $this->paginator->paginateQuery(
                $this->pacientsByTipo($query),
                $pagination,
            ),
        ];
    }

    /**
     * @param  Builder<Pacient>  $query
     * @return Collection<string, int>
     */
    private function patientCounts(Builder $query): Collection
    {
        /** @var Collection<string, int> $counts */
        $counts = (clone $query)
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
     * @param  Builder<Pacient>  $query
     * @return Builder<Pacient>
     */
    private function pacientsByTipo(Builder $query): Builder
    {
        $bindings = [];
        $conditions = [];

        foreach (PacientTipo::cases() as $tipo) {
            $conditions[] = 'WHEN ? THEN ?';
            $bindings[] = $tipo->value;
            $bindings[] = $tipo->weight();
        }

        return (clone $query)
            ->orderByRaw('CASE tipo '.implode(' ', $conditions).' END DESC', $bindings)
            ->orderBy('name')
            ->orderBy('id');
    }
}
