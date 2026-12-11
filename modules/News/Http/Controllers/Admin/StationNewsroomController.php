<?php

namespace Modules\News\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Modules\News\Services\NewsroomSettings;
use Modules\Radio\Models\RadioStation;

/**
 * Pro control in the admin station form ("Newsroom" panel): turn a premium
 * station's newsroom on/off and set its public path. Same gate as the
 * station edit form itself (radio.update).
 */
class StationNewsroomController extends Controller
{
    public function update(Request $request, RadioStation $station): RedirectResponse
    {
        Gate::authorize('radio.update');

        $validated = $request->validate([
            'enabled' => ['required', 'boolean'],
            'path' => ['nullable', 'string', 'max:'.NewsroomSettings::PATH_MAX_LENGTH],
        ]);

        if (! $station->isPremium()) {
            throw ValidationException::withMessages([
                'enabled' => __('news_admin.admin.premium_only'),
            ]);
        }

        try {
            NewsroomSettings::save($station, (bool) $validated['enabled'], $validated['path'] ?? null);
        } catch (ValidationException $exception) {
            throw ValidationException::withMessages(['path' => $exception->errors()['newsroom.path'] ?? [__('news.validation.path_format')]]);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('news_admin.flash.newsroom_settings_saved')]);

        return back();
    }
}
