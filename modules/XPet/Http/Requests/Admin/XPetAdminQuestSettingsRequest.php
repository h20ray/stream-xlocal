<?php

namespace Modules\XPet\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class XPetAdminQuestSettingsRequest extends FormRequest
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
            'daily_listening_target_seconds' => ['required', 'integer', 'min:60', 'max:86400'],
            'daily_listening_reward_coins' => ['required', 'integer', 'min:1'],
            'daily_listening_reward_exp' => ['required', 'integer', 'min:1'],
        ];
    }
}
