<?php

namespace Modules\XPet\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class XPetClaimQuestRequest extends FormRequest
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
            'tier' => ['nullable', 'string', 'in:warmup,groove,superfan'],
        ];
    }
}
