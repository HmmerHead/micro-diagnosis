<?php

namespace App\Modules\Person\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['name', 'age', 'observation'])]
class Person extends Model
{
}
