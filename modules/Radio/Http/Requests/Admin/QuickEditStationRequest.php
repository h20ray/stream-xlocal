<?php

namespace Modules\Radio\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class QuickEditStationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'category_id' => ['nullable', 'integer', 'exists:radio_taxonomies,id,type,category'],
            'status' => ['required', 'string', 'in:draft,published'],
            'visibility' => ['required', 'string', 'in:public,private'],
        ];
    }
}
