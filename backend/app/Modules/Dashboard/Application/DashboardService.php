<?php

namespace App\Modules\Dashboard\Application;

use App\Modules\Doctor\Models\Doctor;
use App\Modules\Pacient\Domain\PacientFilters;
use App\Modules\Pacient\Models\Pacient;
use App\Modules\Pacient\Models\PacientTipo;
use App\Modules\Pacient\Models\PacientTipoOpcao;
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
     *     ranking_por_tipo: Collection<int, array{
     *         tipo: string,
     *         label: string,
     *         opcoes: list<array{opcao: string, label: string, total: int, posicao: int}>
     *     }>,
     *     pacientes: LengthAwarePaginator<int, Pacient>
     * }
     */
    public function forDoctor(
        Doctor $doctor,
        Pagination $pagination,
        PacientFilters $filters,
    ): array {
        $query = $filters->apply($doctor->pacients()->getQuery());

        return [
            'total' => (clone $query)->count(),
            'ranking_por_tipo' => $this->rankingByTipo($query),
            'pacientes' => $this->paginator->paginateQuery(
                (clone $query)
                    ->with('latestTipoAvaliacao.latestRevisao.opcoes')
                    ->orderBy('name')
                    ->orderBy('id'),
                $pagination,
            ),
        ];
    }

    /**
     * @param  Builder<Pacient>  $query
     * @return Collection<int, array{
     *     tipo: string,
     *     label: string,
     *     opcoes: list<array{opcao: string, label: string, total: int, posicao: int}>
     * }>
     */
    private function rankingByTipo(Builder $query): Collection
    {
        return PacientTipo::query()
            ->where('is_active', true)
            ->with(['opcoes' => fn ($query) => $query
                ->where('is_active', true)
                ->orderBy('position')])
            ->orderBy('position')
            ->get()
            ->map(function (PacientTipo $tipo) use ($query): array {
                /** @var list<array{opcao: string, label: string, total: int, posicao: int}> $opcoes */
                $opcoes = $tipo->opcoes
                    ->map(fn (PacientTipoOpcao $opcao): array => [
                        'opcao' => $opcao->code,
                        'label' => $opcao->label,
                        'total' => $this->patientCountForOption($query, $tipo, $opcao),
                        'position' => $opcao->position,
                    ])
                    ->sortBy([
                        ['total', 'desc'],
                        ['position', 'desc'],
                    ])
                    ->values()
                    ->map(fn (array $item, int $index): array => [
                        'opcao' => $item['opcao'],
                        'label' => $item['label'],
                        'total' => $item['total'],
                        'posicao' => $index + 1,
                    ])
                    ->all();

                return [
                    'tipo' => $tipo->code,
                    'label' => $tipo->label,
                    'opcoes' => $opcoes,
                ];
            });
    }

    /** @param  Builder<Pacient>  $query */
    private function patientCountForOption(
        Builder $query,
        PacientTipo $tipo,
        PacientTipoOpcao $opcao,
    ): int {
        return (clone $query)
            ->whereHas(
                'latestTipoAvaliacao.latestRevisao.opcoes',
                fn (Builder $options): Builder => $options
                    ->where('tipo_code', $tipo->code)
                    ->where('opcao_code', $opcao->code),
            )
            ->count();
    }
}
