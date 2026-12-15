<?php

namespace Modules\XPet\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class XPetGachaRollRequest extends FormRequest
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
            'count' => ['sometimes', 'integer', 'in:1,5'],
            'auto_sell_duplicates' => ['sometimes', 'boolean'],
        ];
    }
}
