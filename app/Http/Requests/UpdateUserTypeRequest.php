<?php

namespace App\Http\Requests;

use App\Enums\UserType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateUserTypeRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'type' => ['required', 'integer', Rule::in(UserType::values())],
        ];
    }
}
