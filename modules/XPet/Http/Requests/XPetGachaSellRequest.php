<?php

namespace Modules\XPet\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class XPetGachaSellRequest extends FormRequest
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
            'rarity' => ['required', 'string', 'in:common,uncommon,rare,epic,legendary'],
            'skin' => ['required', 'string', 'max:100'],
        ];
    }
}
