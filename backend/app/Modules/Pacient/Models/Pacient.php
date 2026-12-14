<?php

namespace App\Modules\Pacient\Models;

use Database\Factories\PacientFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'age', 'observation'])]
class Pacient extends Model
{
    /** Nome da tabela usada pela entidade Pacient. */
    protected $table = 'pacients';

    /** @use HasFactory<PacientFactory> */
    use HasFactory;

    protected static function newFactory(): PacientFactory
    {
        return PacientFactory::new();
    }
}
