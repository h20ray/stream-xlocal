<?php

namespace Modules\Profile\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Profile\Models\XLocalUserProfile;
use Modules\Profile\Services\XLocalUsernameService;

/**
 * @author Andoru
 */
class XLocalProfileIdentityRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * The identity form submits multipart data (avatar/banner files), so string
     * booleans must be normalized before the 'boolean' validation rules run.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'username' => XLocalUsernameService::normalize((string) $this->input('username', '')),
            'remove_avatar' => $this->boolean('remove_avatar'),
            'remove_banner' => $this->boolean('remove_banner'),
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $userId = $this->user()?->id;

        return [
            'name' => ['sometimes', 'string', 'max:255'],
            'username' => [
                'required',
                'string',
                'max:30',
                'regex:/^[a-z0-9][a-z0-9._-]{2,29}$/',
                Rule::unique('xlocal_user_profiles', 'username')->ignore($userId, 'user_id'),
            ],
            'bio' => ['nullable', 'string', 'max:500'],
            'location' => ['nullable', 'string', 'max:120'],
            'website' => ['nullable', 'url', 'max:255', 'regex:/^https?:\/\//i'],
            'visibility' => [
                'required',
                Rule::in([XLocalUserProfile::VISIBILITY_PRIVATE, XLocalUserProfile::VISIBILITY_PUBLIC]),
            ],
            'avatar' => ['nullable', 'image', 'mimes:jpeg,png,gif,webp', 'max:2048'],
            'banner' => ['nullable', 'image', 'mimes:jpeg,png,gif,webp', 'max:4096'],
            'remove_avatar' => ['sometimes', 'boolean'],
            'remove_banner' => ['sometimes', 'boolean'],
        ];
    }
}
