<?php

namespace Modules\XPet\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class XPetAdminAwardAllRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'bonus_exp' => ['nullable', 'integer', 'min:0'],
            'bonus_coins' => ['nullable', 'integer', 'min:0'],
            'announcement' => ['nullable', 'string', 'max:255'],
        ];
    }
}
