<?php

namespace App\Modules\Pacient\Models;

use Database\Factories\PacientTipoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property string $code
 * @property string $label
 * @property int $position
 * @property bool $is_active
 */
#[Fillable(['code', 'label', 'position', 'is_active'])]
class PacientTipo extends Model
{
    /** Nome da tabela usada pela entidade PacientTipo. */
    protected $table = 'pacient_tipos';

    /** @use HasFactory<PacientTipoFactory> */
    use HasFactory;

    /** @return HasMany<PacientTipoOpcao, $this> */
    public function opcoes(): HasMany
    {
        return $this->hasMany(PacientTipoOpcao::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'position' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    protected static function newFactory(): PacientTipoFactory
    {
        return PacientTipoFactory::new();
    }
}
