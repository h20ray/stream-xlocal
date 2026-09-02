<?php

namespace Modules\XPet\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class XPetAdminItemRequest extends FormRequest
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
            'name' => ['required', 'string', 'max:100'],
            'item_key' => ['nullable', 'string', 'max:100'],
            'type' => ['required', 'string', 'in:accessory,emote,skin'],
            'rarity' => ['required', 'string', 'in:common,uncommon,rare,epic,legendary,special'],
            'price_coins' => ['required', 'integer', 'min:0'],
            'min_streak_required' => ['nullable', 'integer', 'min:0'],
            'stock' => ['nullable', 'integer'],
            'is_custom' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
            'drop_weight' => ['nullable', 'integer', 'min:0'],
        ];
    }
}
