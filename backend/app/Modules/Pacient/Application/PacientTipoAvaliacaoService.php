<?php

namespace App\Modules\Pacient\Application;

use App\Modules\Doctor\Models\Doctor;
use App\Modules\Pacient\Models\Pacient;
use App\Modules\Pacient\Models\PacientTipo;
use App\Modules\Pacient\Models\PacientTipoAvaliacao;
use App\Modules\Pacient\Models\PacientTipoAvaliacaoRevisao;
use App\Modules\Pacient\Models\PacientTipoOpcao;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PacientTipoAvaliacaoService
{
    /**
     * @param  array{
     *     evaluated_at: string,
     *     observation?: string|null,
     *     tipos: list<array{tipo: string, opcao: string}>
     * }  $attributes
     */
    public function create(
        Pacient $pacient,
        Doctor $doctor,
        array $attributes,
    ): PacientTipoAvaliacao {
        return DB::transaction(function () use ($pacient, $doctor, $attributes): PacientTipoAvaliacao {
            $pacient = Pacient::query()
                ->lockForUpdate()
                ->findOrFail($pacient->getKey());

            $avaliacao = $pacient->tipoAvaliacoes()->create();
            $this->createRevision($avaliacao, $doctor, 1, $attributes);

            return $avaliacao->loadMissing(['latestRevisao.opcoes']);
        });
    }

    /**
     * @param  array{
     *     evaluated_at: string,
     *     observation?: string|null,
     *     expected_revision: int,
     *     correction_reason: string,
     *     tipos: list<array{tipo: string, opcao: string}>
     * }  $attributes
     */
    public function correct(
        PacientTipoAvaliacao $avaliacao,
        Doctor $doctor,
        array $attributes,
    ): PacientTipoAvaliacao {
        return DB::transaction(function () use ($avaliacao, $doctor, $attributes): PacientTipoAvaliacao {
            $avaliacao = PacientTipoAvaliacao::query()
                ->lockForUpdate()
                ->findOrFail($avaliacao->getKey());
            $latest = $avaliacao->revisoes()
                ->with('opcoes')
                ->orderByDesc('revision')
                ->firstOrFail();

            if ($latest->revision !== $attributes['expected_revision']) {
                throw ValidationException::withMessages([
                    'expected_revision' => 'Esta avaliação foi alterada por outra correção. Reabra a avaliação antes de tentar novamente.',
                ]);
            }

            $selections = $this->resolveSelections($attributes['tipos']);
            $evaluatedAt = $this->evaluatedAt($attributes['evaluated_at']);
            $observation = $this->observation($attributes['observation'] ?? null);

            if ($this->isUnchanged($latest, $evaluatedAt, $observation, $selections)) {
                throw ValidationException::withMessages([
                    'tipos' => 'A correção precisa alterar ao menos a combinação, a data ou a observação.',
                ]);
            }

            $this->createRevision(
                $avaliacao,
                $doctor,
                $latest->revision + 1,
                $attributes,
                $attributes['correction_reason'],
                $selections,
                $evaluatedAt,
                $observation,
            );

            return $avaliacao->load(['latestRevisao.opcoes']);
        });
    }

    /**
     * @param  array{
     *     evaluated_at: string,
     *     observation?: string|null,
     *     tipos: list<array{tipo: string, opcao: string}>
     * }  $attributes
     * @param  list<array{tipo: PacientTipo, opcao: PacientTipoOpcao}>|null  $selections
     */
    private function createRevision(
        PacientTipoAvaliacao $avaliacao,
        Doctor $doctor,
        int $revisionNumber,
        array $attributes,
        ?string $correctionReason = null,
        ?array $selections = null,
        ?CarbonImmutable $evaluatedAt = null,
        ?string $observation = null,
    ): void {
        $selections ??= $this->resolveSelections($attributes['tipos']);
        $evaluatedAt ??= $this->evaluatedAt($attributes['evaluated_at']);
        $observation ??= $this->observation($attributes['observation'] ?? null);

        $revision = $avaliacao->revisoes()->create([
            'doctor_id' => $doctor->id,
            'revision' => $revisionNumber,
            'evaluated_at' => $evaluatedAt,
            'observation' => $observation,
            'correction_reason' => $correctionReason,
        ]);

        foreach ($selections as $selection) {
            $tipo = $selection['tipo'];
            $opcao = $selection['opcao'];

            $revision->opcoes()->create([
                'pacient_tipo_id' => $tipo->id,
                'pacient_tipo_opcao_id' => $opcao->id,
                'tipo_code' => $tipo->code,
                'tipo_label' => $tipo->label,
                'opcao_code' => $opcao->code,
                'opcao_label' => $opcao->label,
            ]);
        }
    }

    /**
     * @param  list<array{tipo: string, opcao: string}>  $values
     * @return list<array{tipo: PacientTipo, opcao: PacientTipoOpcao}>
     */
    private function resolveSelections(array $values): array
    {
        $tipos = PacientTipo::query()
            ->where('is_active', true)
            ->with(['opcoes' => fn ($query) => $query->where('is_active', true)])
            ->orderBy('position')
            ->get();

        $selections = [];

        foreach ($values as $index => $value) {
            if (isset($selections[$value['tipo']])) {
                throw ValidationException::withMessages([
                    "tipos.{$index}.tipo" => 'Cada tipo pode ser informado somente uma vez.',
                ]);
            }

            /** @var PacientTipo|null $tipo */
            $tipo = $tipos->firstWhere('code', $value['tipo']);
            if ($tipo === null) {
                throw ValidationException::withMessages([
                    "tipos.{$index}.tipo" => 'O tipo informado está inativo ou não existe.',
                ]);
            }

            /** @var PacientTipoOpcao|null $opcao */
            $opcao = $tipo->opcoes->firstWhere('code', $value['opcao']);
            if ($opcao === null) {
                throw ValidationException::withMessages([
                    "tipos.{$index}.opcao" => 'A opção não pertence ao tipo informado ou está inativa.',
                ]);
            }

            $selections[$value['tipo']] = [
                'tipo' => $tipo,
                'opcao' => $opcao,
            ];
        }

        if (count($selections) !== $tipos->count()) {
            throw ValidationException::withMessages([
                'tipos' => 'Informe uma opção para cada tipo ativo.',
            ]);
        }

        return $tipos
            ->map(fn (PacientTipo $tipo): array => $selections[$tipo->code])
            ->all();
    }

    private function evaluatedAt(string $value): CarbonImmutable
    {
        return CarbonImmutable::createFromFormat('!Y-m-d', $value);
    }

    private function observation(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = trim($value);

        return $value === '' ? null : $value;
    }

    /**
     * @param  list<array{tipo: PacientTipo, opcao: PacientTipoOpcao}>  $selections
     */
    private function isUnchanged(
        PacientTipoAvaliacaoRevisao $latest,
        CarbonImmutable $evaluatedAt,
        ?string $observation,
        array $selections,
    ): bool {
        if (
            $latest->evaluated_at->format('Y-m-d') !== $evaluatedAt->format('Y-m-d')
            || $latest->observation !== $observation
        ) {
            return false;
        }

        $current = $latest->opcoes
            ->keyBy('tipo_code')
            ->map(fn ($opcao): string => $opcao->opcao_code)
            ->all();
        $next = collect($selections)
            ->mapWithKeys(fn (array $selection): array => [
                $selection['tipo']->code => $selection['opcao']->code,
            ])
            ->all();

        return $current === $next;
    }
}
