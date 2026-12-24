<?php

namespace App\Modules\Pacient\Models;

use Database\Factories\PacientTipoOpcaoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $code
 * @property string $label
 * @property int $position
 * @property bool $is_active
 * @property PacientTipo $tipo
 */
#[Fillable(['pacient_tipo_id', 'code', 'label', 'position', 'is_active'])]
class PacientTipoOpcao extends Model
{
    /** @var string */
    protected $table = 'pacient_tipo_opcoes';

    /** @use HasFactory<PacientTipoOpcaoFactory> */
    use HasFactory;

    /** @return BelongsTo<PacientTipo, $this> */
    public function tipo(): BelongsTo
    {
        return $this->belongsTo(PacientTipo::class, 'pacient_tipo_id');
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'position' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    protected static function newFactory(): PacientTipoOpcaoFactory
    {
        return PacientTipoOpcaoFactory::new();
    }
}
