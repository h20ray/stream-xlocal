<?php

namespace Modules\XPet\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class XPetPurchaseRequest extends FormRequest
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
            'type' => ['required', 'string', 'in:accessory,emote,skin'],
            'item_key' => ['required', 'string', 'max:100'],
        ];
    }
}
