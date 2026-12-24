<?php

namespace App\Modules\Pacient\Application;

use App\Models\User;
use App\Modules\Doctor\Models\Doctor;
use App\Modules\Pacient\Models\Pacient;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\Request;

final class AuthenticatedDoctor
{
    public function from(Request $request): Doctor
    {
        /** @var User $user */
        $user = $request->user();

        return $user->doctor()->firstOrFail();
    }

    /** @return HasMany<Pacient, Doctor> */
    public function pacients(Request $request): HasMany
    {
        return $this->from($request)->pacients();
    }
}
