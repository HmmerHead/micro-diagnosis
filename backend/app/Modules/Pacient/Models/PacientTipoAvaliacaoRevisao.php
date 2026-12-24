<?php

namespace App\Modules\Pacient\Models;

use App\Modules\Doctor\Models\Doctor;
use Carbon\Carbon;
use Database\Factories\PacientTipoAvaliacaoRevisaoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $revision
 * @property Carbon $evaluated_at
 * @property string|null $observation
 * @property string|null $correction_reason
 */
#[Fillable([
    'avaliacao_id',
    'doctor_id',
    'revision',
    'evaluated_at',
    'observation',
    'correction_reason',
])]
class PacientTipoAvaliacaoRevisao extends Model
{
    /** @var string */
    protected $table = 'pacient_tipo_revisoes';

    /** @use HasFactory<PacientTipoAvaliacaoRevisaoFactory> */
    use HasFactory;

    /** @return BelongsTo<PacientTipoAvaliacao, $this> */
    public function avaliacao(): BelongsTo
    {
        return $this->belongsTo(PacientTipoAvaliacao::class, 'avaliacao_id');
    }

    /** @return BelongsTo<Doctor, $this> */
    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }

    /** @return HasMany<PacientTipoAvaliacaoRevisaoOpcao, $this> */
    public function opcoes(): HasMany
    {
        return $this->hasMany(PacientTipoAvaliacaoRevisaoOpcao::class, 'revisao_id');
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'revision' => 'integer',
            'evaluated_at' => 'datetime',
        ];
    }

    protected static function newFactory(): PacientTipoAvaliacaoRevisaoFactory
    {
        return PacientTipoAvaliacaoRevisaoFactory::new();
    }
}
