<?php

namespace App\Modules\Pacient\Models;

use Database\Factories\PacientTipoAvaliacaoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['pacient_id'])]
class PacientTipoAvaliacao extends Model
{
    /** @var string */
    protected $table = 'pacient_tipo_avaliacoes';

    /** @use HasFactory<PacientTipoAvaliacaoFactory> */
    use HasFactory;

    /** @return BelongsTo<Pacient, $this> */
    public function pacient(): BelongsTo
    {
        return $this->belongsTo(Pacient::class);
    }

    /** @return HasMany<PacientTipoAvaliacaoRevisao, $this> */
    public function revisoes(): HasMany
    {
        return $this->hasMany(PacientTipoAvaliacaoRevisao::class, 'avaliacao_id');
    }

    /** @return HasOne<PacientTipoAvaliacaoRevisao, $this> */
    public function latestRevisao(): HasOne
    {
        return $this->hasOne(PacientTipoAvaliacaoRevisao::class, 'avaliacao_id')
            ->latestOfMany('revision');
    }

    /**
     * @param  Builder<PacientTipoAvaliacao>  $query
     * @return Builder<PacientTipoAvaliacao>
     */
    public function scopeOrderByLatestEvaluatedAt(Builder $query): Builder
    {
        return $query
            ->orderByDesc(PacientTipoAvaliacaoRevisao::query()
                ->select('evaluated_at')
                ->whereColumn(
                    'pacient_tipo_revisoes.avaliacao_id',
                    'pacient_tipo_avaliacoes.id',
                )
                ->orderByDesc('revision')
                ->limit(1))
            ->orderByDesc('pacient_tipo_avaliacoes.id');
    }

    protected static function newFactory(): PacientTipoAvaliacaoFactory
    {
        return PacientTipoAvaliacaoFactory::new();
    }
}
