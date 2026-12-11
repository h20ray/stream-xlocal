<?php

namespace Modules\News\Http\Requests;

use Illuminate\Validation\Rule;
use Modules\Radio\Models\RadioStation;

/**
 * Validation rules for the editable content of a news post, shared by the
 * manual save (SaveNewsPostRequest) and the autosave (AutosaveNewsPostRequest).
 */
final class NewsPostContentRules
{
    public const MAX_TAGS = 20;

    /**
     * @return array<string, mixed>
     */
    public static function for(RadioStation $station): array
    {
        return [
            'title' => ['nullable', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:200'],
            'body' => ['nullable', 'string', 'max:1000000'],
            'excerpt' => ['nullable', 'string', 'max:1000'],
            'featured_image_url' => ['nullable', 'string', 'max:2048', 'regex:#^(https://|http://|/)#'],
            'is_featured' => ['sometimes', 'boolean'],
            'category_ids' => ['sometimes', 'array'],
            'category_ids.*' => [
                'integer',
                Rule::exists('news_categories', 'id')->where('station_id', $station->id),
            ],
            'tags' => ['sometimes', 'array', 'max:'.self::MAX_TAGS],
            'tags.*' => ['string', 'max:60'],
        ];
    }
}
