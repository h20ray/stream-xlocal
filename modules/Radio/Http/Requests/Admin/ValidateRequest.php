<?php

namespace Modules\Radio\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class ValidateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'url' => ['required', 'string', 'url', 'max:255'],
            'provider' => ['nullable', 'string', 'in:azuracast,icecast,shoutcast,revma,radiojar,manual'],
        ];
    }
}
