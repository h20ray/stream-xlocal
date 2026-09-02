<?php

namespace Modules\XPet\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class XPetUpdateOutfitRequest extends FormRequest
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
            'outfit' => ['required', 'array'],
            'outfit.skin' => ['nullable', 'string', 'max:100'],
            'outfit.hat' => ['nullable', 'string', 'max:100'],
            'outfit.emote' => ['nullable', 'string', 'max:100'],
            'outfit.emotes' => ['nullable', 'array', 'max:5'],
            'outfit.emotes.*' => ['string', 'max:100'],
        ];
    }
}
