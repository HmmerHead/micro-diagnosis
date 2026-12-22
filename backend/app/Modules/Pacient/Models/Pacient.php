<?php

namespace App\Modules\Pacient\Models;

use App\Modules\Doctor\Models\Doctor;
use App\Modules\Pacient\Enums\PacientTipo;
use Database\Factories\PacientFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** @property PacientTipo $tipo */
#[Fillable(['name', 'age', 'observation', 'tipo'])]
#[Hidden(['doctor_id'])]
class Pacient extends Model
{
    /** Nome da tabela usada pela entidade Pacient. */
    protected $table = 'pacients';

    /** @use HasFactory<PacientFactory> */
    use HasFactory;

    /** @return BelongsTo<Doctor, $this> */
    public function doctor(): BelongsTo
    {
        return $this->belongsTo(Doctor::class);
    }

    /** @return array<string, class-string> */
    protected function casts(): array
    {
        return ['tipo' => PacientTipo::class];
    }

    protected static function newFactory(): PacientFactory
    {
        return PacientFactory::new();
    }
}
