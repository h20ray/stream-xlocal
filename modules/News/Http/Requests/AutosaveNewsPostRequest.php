<?php

namespace Modules\News\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Modules\Radio\Models\RadioStation;

/**
 * Background autosave of a draft. Carries content only: no intent, no
 * publish date, so it can never change a post's status.
 */
class AutosaveNewsPostRequest extends FormRequest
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
        $station = $this->route('newsStation');
        assert($station instanceof RadioStation);

        return NewsPostContentRules::for($station);
    }
}
