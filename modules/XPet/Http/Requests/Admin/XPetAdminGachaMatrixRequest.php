<?php

namespace Modules\XPet\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class XPetAdminGachaMatrixRequest extends FormRequest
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
        $allowedRarities = 'common,uncommon,rare,epic,legendary';

        return [
            'prices' => ['required', "array:{$allowedRarities}"],
            'prices.common' => ['required', 'integer', 'min:1'],
            'prices.uncommon' => ['required', 'integer', 'min:1'],
            'prices.rare' => ['required', 'integer', 'min:1'],
            'prices.epic' => ['required', 'integer', 'min:1'],
            'prices.legendary' => ['required', 'integer', 'min:1'],
            'refunds' => ['required', "array:{$allowedRarities}"],
            'refunds.common' => ['required', 'integer', 'min:0'],
            'refunds.uncommon' => ['required', 'integer', 'min:0'],
            'refunds.rare' => ['required', 'integer', 'min:0'],
            'refunds.epic' => ['required', 'integer', 'min:0'],
            'refunds.legendary' => ['required', 'integer', 'min:0'],
        ];
    }
}
