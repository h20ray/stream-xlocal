<?php

namespace Modules\XPet\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class XPetHatchRequest extends FormRequest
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
        ];
    }
}
