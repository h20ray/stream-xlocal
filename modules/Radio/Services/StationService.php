<?php

namespace Modules\Radio\Services;

use Illuminate\Support\Str;
use Modules\Radio\Contracts\ProviderContract;
use Modules\Radio\Models\RadioStation;

class StationService
{
    public function __construct(
        protected ProviderContract $provider
    ) {}

    /**
     * Create a new radio station.
     */
    public function create(array $data): RadioStation
    {
        if (empty($data['slug'])) {
            $data['slug'] = Str::slug($data['name']);
        }

        // Ensure unique slug
        $originalSlug = $data['slug'];
        $count = 1;
        while (RadioStation::where('slug', $data['slug'])->exists()) {
            $data['slug'] = $originalSlug.'-'.$count++;
        }

        unset($data['logo'], $data['banner']);

        return RadioStation::create($data);
    }

    /**
     * Update an existing radio station.
     */
    public function update(RadioStation $station, array $data): bool
    {
        if (isset($data['name']) && (! isset($data['slug']) || empty($data['slug']))) {
            $data['slug'] = Str::slug($data['name']);
        }

        if (isset($data['slug']) && $data['slug'] !== $station->slug) {
            $originalSlug = $data['slug'];
            $count = 1;
            while (RadioStation::where('slug', $data['slug'])->where('id', '!=', $station->id)->exists()) {
                $data['slug'] = $originalSlug.'-'.$count++;
            }
        }

        unset($data['logo'], $data['banner'], $data['remove_logo'], $data['remove_banner']);

        return $station->update($data);
    }

    /**
     * Duplicate a station as a draft.
     */
    public function duplicate(RadioStation $station): RadioStation
    {
        $replica = $station->replicate();
        $replica->name = $station->name.' (Copy)';
        $replica->slug = Str::slug($replica->name);
        $replica->status = 'draft';

        // Ensure unique slug
        $originalSlug = $replica->slug;
        $count = 1;
        while (RadioStation::where('slug', $replica->slug)->exists()) {
            $replica->slug = $originalSlug.'-'.$count++;
        }

        $replica->save();

        return $replica;
    }

    /**
     * Delete a station.
     */
    public function delete(RadioStation $station): bool
    {
        return $station->delete();
    }
}
