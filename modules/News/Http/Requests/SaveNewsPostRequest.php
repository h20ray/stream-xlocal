<?php

namespace Modules\News\Http\Requests;

use Carbon\CarbonInterface;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Modules\Radio\Models\RadioStation;

/**
 * Manual save from the post editor: "Simpan Draf" (draft), "Terbitkan" /
 * "Jadwalkan" / "Perbarui" (publish) or "Kirim untuk Ditinjau" (submit).
 * Authorization per intent happens in the controller through NewsPostPolicy.
 */
class SaveNewsPostRequest extends FormRequest
{
    public const INTENT_DRAFT = 'draft';

    public const INTENT_PUBLISH = 'publish';

    public const INTENT_SUBMIT = 'submit';

    /**
     * Format of the "jadwalkan" date-time input (<input type="datetime-local">),
     * read in config('app.timezone').
     */
    public const DATE_FORMAT = 'Y-m-d\TH:i';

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

        $intent = $this->input('intent');
        $needsTitle = in_array($intent, [self::INTENT_PUBLISH, self::INTENT_SUBMIT], true);

        return [
            ...NewsPostContentRules::for($station),
            'title' => [$needsTitle ? 'required' : 'nullable', 'string', 'max:255'],
            'intent' => ['required', Rule::in([self::INTENT_DRAFT, self::INTENT_PUBLISH, self::INTENT_SUBMIT])],
            'published_at' => ['nullable', 'date_format:'.self::DATE_FORMAT],
        ];
    }

    public function intent(): string
    {
        return (string) $this->validated('intent');
    }

    /**
     * The chosen publish time, or null for "Terbitkan segera".
     */
    public function publishAt(): ?CarbonInterface
    {
        $value = $this->validated('published_at');

        if (! is_string($value) || $value === '') {
            return null;
        }

        return Carbon::createFromFormat(self::DATE_FORMAT, $value, (string) config('app.timezone')) ?: null;
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'title' => __('news_admin.fields.title'),
            'published_at' => __('news_admin.fields.published_at'),
            'featured_image_url' => __('news_admin.fields.featured_image'),
        ];
    }
}
