<?php

namespace App\Modules\Dashboard\Application;

use App\Modules\Doctor\Models\Doctor;
use App\Modules\Pacient\Domain\PacientFilters;
use App\Modules\Pacient\Models\Pacient;
use App\Modules\Pacient\Models\PacientTipo;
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
     * @return Collection<int, int>
     */
    private function patientCounts(Builder $query): Collection
    {
        /** @var Collection<int, int> $counts */
        $counts = (clone $query)
            ->selectRaw('pacient_tipo_id, COUNT(*) as total')
            ->groupBy('pacient_tipo_id')
            ->pluck('total', 'pacient_tipo_id')
            ->map(fn (mixed $count): int => (int) $count);

        return $counts;
    }

    /**
     * @param  Collection<int, int>  $counts
     * @return Collection<int, array{tipo: string, label: string, total: int, posicao: int}>
     */
    private function rankingByTipo(Collection $counts): Collection
    {
        return PacientTipo::query()
            ->get()
            ->map(fn (PacientTipo $tipo): array => [
                'tipo' => $tipo->value,
                'label' => $tipo->label,
                'total' => $counts->get((int) $tipo->getKey(), 0),
                'weight' => $tipo->weight,
                'id' => (int) $tipo->getKey(),
            ])
            ->sortBy([
                ['total', 'desc'],
                ['weight', 'desc'],
                ['id', 'asc'],
            ])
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
        return (clone $query)
            ->join('pacient_tipos', 'pacient_tipos.id', '=', 'pacients.pacient_tipo_id')
            ->select('pacients.*')
            ->orderByDesc('pacient_tipos.weight')
            ->orderBy('pacients.name')
            ->orderBy('pacients.id');
    }
}
