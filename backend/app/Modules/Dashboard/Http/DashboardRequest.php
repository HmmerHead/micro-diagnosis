<?php

namespace App\Modules\Dashboard\Http;

use App\Modules\Pacient\Http\Requests\Concerns\ValidatesPacientFilters;
use Illuminate\Foundation\Http\FormRequest;

class DashboardRequest extends FormRequest
{
    use ValidatesPacientFilters;

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return $this->pacientFilterRules();
    }
}
