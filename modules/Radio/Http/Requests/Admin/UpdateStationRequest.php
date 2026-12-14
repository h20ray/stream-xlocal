<?php

namespace Modules\Radio\Http\Requests\Admin;

use App\Models\RouteAlias;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Radio\Models\RadioStation;
use Modules\Radio\Rules\ValidSocialLinkUrl;

class UpdateStationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $settings = $this->input('settings_json', []);

        // When sent as multipart form-data, nested objects may arrive as a JSON string
        if (is_string($settings)) {
            $settings = json_decode($settings, true) ?? [];
        }

        if (isset($settings['lyrics_sync_offset']) && ($settings['lyrics_sync_offset'] === '' || $settings['lyrics_sync_offset'] === null)) {
            $settings['lyrics_sync_offset'] = 0.0;
        } elseif (isset($settings['lyrics_sync_offset'])) {
            $settings['lyrics_sync_offset'] = (float) $settings['lyrics_sync_offset'];
        }

        if (isset($settings['latitude']) && $settings['latitude'] === '') {
            $settings['latitude'] = null;
        }
        if (isset($settings['longitude']) && $settings['longitude'] === '') {
            $settings['longitude'] = null;
        }
        if (isset($settings['radius_meters']) && $settings['radius_meters'] === '') {
            $settings['radius_meters'] = null;
        }

        foreach (['lyrics_enabled', 'health_check_enabled', 'metadata_sync_enabled', 'request_location_restriction_enabled', 'stream_proxy_enabled'] as $boolKey) {
            if (isset($settings[$boolKey])) {
                $settings[$boolKey] = filter_var($settings[$boolKey], FILTER_VALIDATE_BOOLEAN);
            }
        }

        // Normalize empty date strings and optional fields to null so validation rules don't fail
        $merged = [
            'settings_json' => $settings,
            'category_id' => $this->input('category_id') ?: null,
            'network_id' => $this->input('network_id') ?: null,
            'bitrate' => $this->input('bitrate') !== '' && $this->input('bitrate') !== null ? (int) $this->input('bitrate') : null,
            'custom_slug' => $this->input('custom_slug') ?: null,
            'website' => $this->input('website') ?: null,
            'api_base_url' => $this->input('api_base_url') ?: null,
            'station_identifier' => $this->input('station_identifier') ?: null,
            'mount_name' => $this->input('mount_name') ?: null,
            'codec' => $this->input('codec') ?: null,
            'genre' => $this->input('genre') ?: null,
            'frequency' => $this->input('frequency') ?: null,
            'country' => $this->input('country') ?: null,
            'city' => $this->input('city') ?: null,
            'language' => $this->input('language') ?: null,
            'description' => $this->input('description') ?: null,
            'seo_title' => $this->input('seo_title') ?: null,
            'seo_description' => $this->input('seo_description') ?: null,
            'primary_color' => $this->input('primary_color') ?: null,
            'premium_starts_at' => $this->input('premium_starts_at') ?: null,
            'premium_ends_at' => $this->input('premium_ends_at') ?: null,
            'verified_starts_at' => $this->input('verified_starts_at') ?: null,
            'verified_ends_at' => $this->input('verified_ends_at') ?: null,
        ];

        foreach (['supports_metadata', 'supports_history', 'supports_listeners', 'supports_artwork', 'supports_requests', 'is_premium', 'is_verified', 'is_network_parent', 'remove_logo', 'remove_banner', 'remove_cover', 'remove_pwa_icon'] as $boolField) {
            if ($this->has($boolField)) {
                $merged[$boolField] = $this->boolean($boolField);
            }
        }

        if ($this->has('social_links')) {
            $socialLinks = $this->input('social_links');
            if (is_string($socialLinks)) {
                $merged['social_links'] = $socialLinks === '' ? [] : (json_decode($socialLinks, true) ?? []);
            }
        }

        $this->merge($merged);
    }

    public function rules(): array
    {
        return [
            'provider' => ['required', 'string', 'in:azuracast,icecast,shoutcast,revma,radiojar,manual'],
            'name' => ['required', 'string', 'max:255'],
            'frequency' => ['nullable', 'string', 'max:50'],
            'slug' => ['nullable', 'string', 'max:255'],
            'custom_slug' => [
                'nullable',
                'string',
                'max:255',
                'alpha_dash',
                'unique:route_aliases,alias,'.($this->route('id') ? (string) RouteAlias::where('model_type', RadioStation::class)->where('model_id', $this->route('id'))->value('id') : 'NULL'),
                function ($attribute, $value, $fail) {
                    if (! empty($value) && ! $this->boolean('is_premium')) {
                        $fail(__('validation.custom_slug_premium_only'));
                    }
                },
            ],
            'description' => ['nullable', 'string'],
            'website' => ['nullable', 'string', 'url', 'max:255'],
            'country' => ['nullable', 'string', 'max:100'],
            'city' => ['nullable', 'string', 'max:100'],
            'language' => ['nullable', 'string', 'max:100'],
            'genre' => ['nullable', 'string', 'max:255'],
            'tags' => ['nullable', 'array'],
            'category_id' => ['nullable', 'integer', 'exists:radio_taxonomies,id,type,category'],
            'network_id' => ['nullable', 'integer', 'exists:radio_networks,id'],
            'is_network_parent' => ['boolean'],
            'status' => ['required', 'string', 'in:draft,published'],
            'visibility' => ['required', 'string', 'in:public,private'],

            'stream_url' => ['required', 'string', 'max:2048'],
            'api_base_url' => ['nullable', 'string', 'max:2048'],
            'station_identifier' => ['nullable', 'string', 'max:255'],
            'mount_name' => ['nullable', 'string', 'max:255'],
            'codec' => ['nullable', 'string', 'max:255'],
            'bitrate' => ['nullable', 'integer', 'min:8', 'max:320'],

            'logo' => ['nullable', 'image', 'mimes:png,jpg,jpeg,gif,webp', 'max:5120'],
            'banner' => ['nullable', 'image', 'mimes:png,jpg,jpeg,gif,webp', 'max:5120'],
            'cover' => ['nullable', 'image', 'mimes:png,jpg,jpeg,gif,webp', 'max:5120'],
            'pwa_icon' => ['nullable', 'image', 'mimes:png,jpg,jpeg,gif,webp', 'max:5120'],
            'remove_logo' => ['nullable', 'boolean'],
            'remove_banner' => ['nullable', 'boolean'],
            'remove_cover' => ['nullable', 'boolean'],
            'remove_pwa_icon' => ['nullable', 'boolean'],

            'supports_metadata' => ['boolean'],
            'supports_history' => ['boolean'],
            'supports_listeners' => ['boolean'],
            'supports_artwork' => ['boolean'],
            'supports_requests' => ['boolean'],

            'is_premium' => ['boolean'],
            'premium_starts_at' => ['nullable', 'date'],
            'premium_ends_at' => ['nullable', 'date', 'after_or_equal:premium_starts_at'],
            'is_verified' => ['boolean'],
            'verified_starts_at' => ['nullable', 'date'],
            'verified_ends_at' => ['nullable', 'date', 'after_or_equal:verified_starts_at'],

            'seo_title' => ['nullable', 'string', 'max:255'],
            'seo_description' => ['nullable', 'string'],
            'primary_color' => ['nullable', 'string', 'regex:/^#([A-Fa-f0-9]{6})$/'],

            'settings_json' => ['nullable', 'array'],
            'settings_json.artwork_source' => ['nullable', 'string', 'max:255'],
            'settings_json.default_artwork_url' => ['nullable', 'string', 'max:2048'],
            'settings_json.lyrics_enabled' => ['nullable', 'boolean'],
            'settings_json.lyrics_provider' => ['nullable', 'string', 'max:255'],
            'settings_json.lyrics_api_key' => ['nullable', 'string', 'max:255'],
            'settings_json.lyrics_sync_offset' => ['nullable', 'numeric', 'min:-5', 'max:5'],
            'settings_json.health_check_enabled' => ['nullable', 'boolean'],
            'settings_json.health_check_interval' => ['nullable', 'integer'],
            'settings_json.metadata_sync_enabled' => ['nullable', 'boolean'],
            'settings_json.metadata_sync_interval' => ['nullable', 'integer'],
            'settings_json.metadata_method' => ['nullable', 'string', 'in:auto,websocket,sse,polling'],
            'settings_json.metadata_source' => ['nullable', 'string', 'max:255'],
            'settings_json.custom_title' => ['nullable', 'string', 'max:255'],
            'settings_json.custom_artist' => ['nullable', 'string', 'max:255'],
            'settings_json.listener_source' => ['nullable', 'string', 'max:255'],
            'settings_json.listener_stats_url' => ['nullable', 'string', 'max:2048'],
            'settings_json.request_location_restriction_enabled' => ['nullable', 'boolean'],
            'settings_json.stream_proxy_enabled' => ['nullable', 'boolean'],
            'settings_json.latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'settings_json.longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'settings_json.radius_meters' => ['nullable', 'integer', 'min:1'],
            'settings_json.pwa_name' => ['nullable', 'string', 'max:255'],
            'settings_json.pwa_short_name' => ['nullable', 'string', 'max:255'],
            'settings_json.pwa_description' => ['nullable', 'string', 'max:500'],
            'settings_json.pwa_icon_url' => ['nullable', 'string', 'max:2048'],
            'settings_json.pwa_theme_color' => ['nullable', 'string', 'regex:/^#([A-Fa-f0-9]{6})$/'],
            'settings_json.pwa_background_color' => ['nullable', 'string', 'regex:/^#([A-Fa-f0-9]{6})$/'],
            'settings_json.title_effect' => ['nullable', 'string', Rule::in(['none', ...RadioStation::TITLE_EFFECTS])],
            'settings_json.title_effect_trigger' => ['nullable', 'string', 'in:hover,click,always'],

            'social_links' => ['nullable', 'array'],
            'social_links.*.id' => ['required', 'string', 'max:50'],
            'social_links.*.icon' => ['required', 'string', 'max:50'],
            'social_links.*.color' => ['required', 'string', 'regex:/^#([A-Fa-f0-9]{6})$/'],
            'social_links.*.label' => ['required', 'string', 'max:100'],
            'social_links.*.url' => ['required', 'string', 'max:2048', new ValidSocialLinkUrl],
        ];
    }
}
