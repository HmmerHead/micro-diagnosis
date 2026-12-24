<?php

namespace App\Modules\Pacient\Models;

use App\Modules\Doctor\Models\Doctor;
use Database\Factories\PacientFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['name', 'age', 'observation'])]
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

    /** @return HasMany<PacientTipoAvaliacao, $this> */
    public function tipoAvaliacoes(): HasMany
    {
        return $this->hasMany(PacientTipoAvaliacao::class);
    }

    /** @return HasOne<PacientTipoAvaliacao, $this> */
    public function latestTipoAvaliacao(): HasOne
    {
        return $this->hasOne(PacientTipoAvaliacao::class)->latestOfMany();
    }

    protected static function newFactory(): PacientFactory
    {
        return PacientFactory::new();
    }
}
