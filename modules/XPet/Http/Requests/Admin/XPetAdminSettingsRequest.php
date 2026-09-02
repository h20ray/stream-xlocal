<?php

namespace Modules\XPet\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class XPetAdminSettingsRequest extends FormRequest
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
            'enabled' => ['nullable', 'boolean'],
            'default_bpm' => ['nullable', 'integer', 'min:1', 'max:300'],
            'honor_titles' => ['nullable', 'array'],
            'honor_titles.*.min_level' => ['required', 'integer', 'min:1'],
            'honor_titles.*.title' => ['required', 'string', 'max:255'],
        ];
    }
}
