<?php

namespace App\Modules\Pacient\Models;

use Database\Factories\PacientTipoAvaliacaoRevisaoOpcaoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'revisao_id',
    'pacient_tipo_id',
    'pacient_tipo_opcao_id',
    'tipo_code',
    'tipo_label',
    'opcao_code',
    'opcao_label',
])]
class PacientTipoAvaliacaoRevisaoOpcao extends Model
{
    /** @var string */
    protected $table = 'pacient_tipo_revisao_opcoes';

    /** @use HasFactory<PacientTipoAvaliacaoRevisaoOpcaoFactory> */
    use HasFactory;

    /** @return BelongsTo<PacientTipoAvaliacaoRevisao, $this> */
    public function revisao(): BelongsTo
    {
        return $this->belongsTo(PacientTipoAvaliacaoRevisao::class, 'revisao_id');
    }

    /** @return BelongsTo<PacientTipo, $this> */
    public function tipo(): BelongsTo
    {
        return $this->belongsTo(PacientTipo::class, 'pacient_tipo_id');
    }

    /** @return BelongsTo<PacientTipoOpcao, $this> */
    public function opcao(): BelongsTo
    {
        return $this->belongsTo(PacientTipoOpcao::class, 'pacient_tipo_opcao_id');
    }

    protected static function newFactory(): PacientTipoAvaliacaoRevisaoOpcaoFactory
    {
        return PacientTipoAvaliacaoRevisaoOpcaoFactory::new();
    }
}
