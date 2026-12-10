<?php

namespace App\Http\Requests\Admin;

use App\UserRole;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GeneralSettingsUpdateRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('remove_site_icon')) {
            $this->merge([
                'remove_site_icon' => $this->boolean('remove_site_icon'),
            ]);
        }
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $allowedDefaultRoles = $this->user()?->role === UserRole::SuperAdmin
            ? array_values(array_map(
                fn (UserRole $role): string => $role->value,
                array_filter(UserRole::cases(), fn (UserRole $role): bool => $role !== UserRole::SuperAdmin),
            ))
            : [UserRole::User->value];

        return [
            'site_title' => ['required', 'string', 'max:255'],
            'tagline' => ['nullable', 'string', 'max:255'],
            'site_icon' => ['nullable', 'image', 'mimes:png,jpg,jpeg,gif,webp', 'max:2048',
                'dimensions:ratio=1/1,min_width=32,min_height=32,max_width=1024,max_height=1024'],
            'remove_site_icon' => ['nullable', 'boolean'],
            'new_user_default_role' => ['required', 'string', Rule::in($allowedDefaultRoles)],
            'site_language' => ['required', 'string', Rule::in(['en', 'id'])],
            'timezone' => ['required', 'string', 'timezone:all'],
            'date_format' => ['required', 'string', 'max:50'],
            'time_format' => ['required', 'string', 'max:20'],
            'week_starts_on' => ['required', 'string', Rule::in(['Monday', 'Sunday', 'Saturday'])],
            'analytics_provider' => ['nullable', 'string', Rule::in(['none', 'plausible', 'ga4'])],
            'analytics_domain' => [
                'nullable',
                'string',
                'max:255',
                'required_if:analytics_provider,plausible',
            ],
            'analytics_id' => [
                'nullable',
                'string',
                'max:50',
                'regex:/^G-[A-Z0-9]+$/i',
                'required_if:analytics_provider,ga4',
            ],
        ];
    }
}
