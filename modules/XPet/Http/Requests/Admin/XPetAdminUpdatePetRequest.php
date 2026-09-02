<?php

namespace Modules\XPet\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class XPetAdminUpdatePetRequest extends FormRequest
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
            'pet_name' => ['nullable', 'string', 'max:50'],
            'custom_bubble' => ['nullable', 'string', 'max:35'],
            'stage' => ['nullable', 'string', 'in:cat,common,uncommon,rare,epic,legendary'],
            'total_exp' => ['nullable', 'integer', 'min:0'],
            'current_streak' => ['nullable', 'integer', 'min:0'],
            'longest_streak' => ['nullable', 'integer', 'min:0'],
            'special_title' => ['nullable', 'string', 'max:100'],
            'skin' => ['nullable', 'string', 'max:100'],
            'is_hidden_from_garden' => ['nullable', 'boolean'],
            'outfits' => ['nullable', 'array'],
            'unlocked_skins' => ['nullable', 'array'],
        ];
    }
}
