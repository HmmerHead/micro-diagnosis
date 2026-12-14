<?php

namespace App\Modules\Pacient\Models;

use Database\Factories\PacientFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'age', 'observation'])]
class Pacient extends Model
{
    /** Nome da tabela usada pela entidade Pacient. */
    protected $table = 'people';

    /** @use HasFactory<PacientFactory> */
    use HasFactory;

    protected static function newFactory(): Factory
    {
        return PacientFactory::new();
    }
}
