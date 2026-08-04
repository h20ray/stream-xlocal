<?php

namespace Modules\Radio\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class DiscoverRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (! $this->has('url') && $this->has('stream_url')) {
            $this->merge([
                'url' => $this->input('stream_url'),
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'url' => ['required', 'string', 'url', 'max:255'],
            'provider' => ['nullable', 'string', 'in:azuracast,icecast,shoutcast,revma,radiojar,manual'],
        ];
    }
}
