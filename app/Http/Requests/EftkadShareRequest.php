<?php

namespace App\Http\Requests;

use App\Enums\UserType;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class EftkadShareRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'membership_codes' => 'required|array|min:1|max:20',
            'membership_codes.*' => ['required', 'string'],
        ];
    }

    /**
     * Visits are only shared with fathers and servants. Checked with one query for all codes
     * rather than an exists rule per code.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $codes = $this->input('membership_codes', []);

            $known = User::whereIn('membership_code', $codes)
                ->whereIn('type', [UserType::FATHER, UserType::SERVANT])
                ->pluck('membership_code')
                ->map(fn ($code) => strtoupper($code))
                ->flip();

            foreach ($codes as $i => $code) {
                if (! isset($known[strtoupper($code)])) {
                    $attribute = "membership_codes.$i";
                    $validator->errors()->add($attribute, trans('validation.exists', ['attribute' => $attribute]));
                }
            }
        });
    }
}
