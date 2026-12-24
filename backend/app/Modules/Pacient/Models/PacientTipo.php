<?php

namespace App\Modules\Pacient\Models;

use Database\Factories\PacientTipoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** @property string $value
 * @property string $label
 * @property int $weight
 */
#[Fillable(['value', 'label', 'weight'])]
class PacientTipo extends Model
{
    /** Nome da tabela usada pela entidade PacientTipo. */
    protected $table = 'pacient_tipos';

    /** @use HasFactory<PacientTipoFactory> */
    use HasFactory;

    /** @return HasMany<Pacient, $this> */
    public function pacients(): HasMany
    {
        return $this->hasMany(Pacient::class);
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['weight' => 'integer'];
    }

    protected static function newFactory(): PacientTipoFactory
    {
        return PacientTipoFactory::new();
    }
}
