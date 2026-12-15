<?php

namespace App\Modules\Doctor\Models;

use App\Models\User;
use App\Modules\Pacient\Models\Pacient;
use Database\Factories\DoctorFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Doctor extends Model
{
    /** @use HasFactory<DoctorFactory> */
    use HasFactory;

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<Pacient, $this> */
    public function pacients(): HasMany
    {
        return $this->hasMany(Pacient::class);
    }

    protected static function newFactory(): DoctorFactory
    {
        return DoctorFactory::new();
    }
}
