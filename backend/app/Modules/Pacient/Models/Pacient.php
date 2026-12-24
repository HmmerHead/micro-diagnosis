<?php

namespace App\Modules\Pacient\Models;

use App\Modules\Doctor\Models\Doctor;
use Database\Factories\PacientFactory;
use Illuminate\Database\Eloquent\Attributes\Appends;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $tipo
 * @property PacientTipo $pacientTipo
 */
#[Fillable(['name', 'age', 'observation', 'pacient_tipo_id'])]
#[Hidden(['doctor_id', 'pacient_tipo_id', 'pacientTipo', 'pacient_tipo'])]
#[Appends(['tipo'])]
class Pacient extends Model
{
    /** Nome da tabela usada pela entidade Pacient. */
    protected $table = 'pacients';

    /** @var list<string> */
    protected $with = ['pacientTipo'];

    /** @use HasFactory<PacientFactory> */
    use HasFactory;

    /** @return BelongsTo<Doctor, $this> */
    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }

    /** @return BelongsTo<PacientTipo, $this> */
    public function pacientTipo(): BelongsTo
    {
        return $this->belongsTo(PacientTipo::class);
    }

    /** @return Attribute<string, never> */
    protected function tipo(): Attribute
    {
        return Attribute::get(fn (): string => $this->pacientTipo->value);
    }

    protected static function newFactory(): PacientFactory
    {
        return PacientFactory::new();
    }
}
