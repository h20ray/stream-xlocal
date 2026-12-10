<?php

declare(strict_types=1);

namespace Modules\Banner\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Banner\Models\Banner;

class BannerController extends Controller
{
    /**
     * List all banners for the admin manager.
     */
    public function index(): Response
    {
        Gate::authorize('banner.manage');

        $banners = Banner::orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->map(fn (Banner $banner) => [
                'id' => $banner->id,
                'title' => $banner->title,
                'image_url' => $banner->image_url,
                'alt_text' => $banner->alt_text,
                'link_url' => $banner->link_url,
                'link_target' => $banner->link_target,
                'placement' => $banner->placement,
                'sort_order' => $banner->sort_order,
                'is_active' => $banner->is_active,
                'starts_at' => $banner->starts_at?->toIso8601String(),
                'ends_at' => $banner->ends_at?->toIso8601String(),
                'click_count' => $banner->click_count,
                'is_live' => $banner->isLive(),
                'is_expired' => $banner->ends_at?->isPast() ?? false,
            ]);

        return Inertia::render('banner/Banners', [
            'banners' => $banners,
            'maxBanners' => config('banner.max_banners', 10),
        ]);
    }

    /**
     * Store a new banner.
     */
    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('banner.manage');

        $count = Banner::count();
        $max = config('banner.max_banners', 10);

        if ($count >= $max) {
            return redirect()->back()->withErrors([
                'limit' => __('banner.banners.limit_reached', ['max' => $max]),
            ]);
        }

        if ($request->has('is_active')) {
            $request->merge([
                'is_active' => $request->boolean('is_active'),
            ]);
        }

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'image' => ['required_without:image_url', 'nullable', 'image', 'mimes:jpeg,png,jpg,webp,gif', 'max:5120'],
            'image_url' => ['required_without:image', 'nullable', 'string', 'max:2048', 'regex:#^(https?://|banners/)#i'],
            'alt_text' => ['nullable', 'string', 'max:255'],
            'link_url' => ['nullable', 'url', 'starts_with:http://,https://', 'max:2048'],
            'link_target' => ['nullable', 'in:_self,_blank'],
            'placement' => ['required', 'array', 'min:1'],
            'placement.*' => ['string', 'in:home,discover'],
            'is_active' => ['boolean'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
        ]);

        $imageUrl = $validated['image_url'] ?? null;

        if ($request->hasFile('image')) {
            $imageUrl = $request->file('image')->store('banners', 'public');
        }

        $sortOrder = (int) Banner::max('sort_order') + 1;

        Banner::create([
            'title' => $validated['title'],
            'image_url' => $imageUrl,
            'alt_text' => $validated['alt_text'] ?? null,
            'link_url' => $validated['link_url'] ?? null,
            'link_target' => $validated['link_target'] ?? '_self',
            'placement' => $validated['placement'],
            'is_active' => $validated['is_active'] ?? true,
            'starts_at' => $validated['starts_at'] ?? null,
            'ends_at' => $validated['ends_at'] ?? null,
            'sort_order' => $sortOrder,
        ]);

        Cache::forget('banners.home');
        Cache::forget('banners.discover');

        Inertia::flash('toast', ['type' => 'success', 'message' => __('banner.banners.created')]);

        return redirect()->back();
    }

    /**
     * Update an existing banner.
     */
    public function update(Request $request, int $id): RedirectResponse
    {
        Gate::authorize('banner.manage');

        $banner = Banner::findOrFail($id);

        if ($request->has('is_active')) {
            $request->merge([
                'is_active' => $request->boolean('is_active'),
            ]);
        }

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp,gif', 'max:5120'],
            'image_url' => ['nullable', 'string', 'max:2048', 'regex:#^(https?://|banners/)#i'],
            'alt_text' => ['nullable', 'string', 'max:255'],
            'link_url' => ['nullable', 'url', 'starts_with:http://,https://', 'max:2048'],
            'link_target' => ['nullable', 'in:_self,_blank'],
            'placement' => ['required', 'array', 'min:1'],
            'placement.*' => ['string', 'in:home,discover'],
            'is_active' => ['boolean'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
        ]);

        /** @var string|null $oldRawImageUrl */
        $oldRawImageUrl = $banner->getRawOriginal('image_url');
        $replacedImage = false;

        if ($request->hasFile('image')) {
            $newImageUrl = $request->file('image')->store('banners', 'public');
            $replacedImage = true;
        } elseif (! empty($validated['image_url']) && $validated['image_url'] !== $banner->image_url) {
            $newImageUrl = $validated['image_url'];
            $replacedImage = true;
        } else {
            $newImageUrl = $oldRawImageUrl;
        }

        $banner->update([
            'title' => $validated['title'],
            'image_url' => $newImageUrl,
            'alt_text' => $validated['alt_text'] ?? null,
            'link_url' => $validated['link_url'] ?? null,
            'link_target' => $validated['link_target'] ?? '_self',
            'placement' => $validated['placement'],
            'is_active' => $validated['is_active'] ?? $banner->is_active,
            'starts_at' => $validated['starts_at'] ?? null,
            'ends_at' => $validated['ends_at'] ?? null,
        ]);

        if ($replacedImage && $oldRawImageUrl !== null && $oldRawImageUrl !== $newImageUrl) {
            $this->deleteLocalImage($oldRawImageUrl);
        }

        Cache::forget('banners.home');
        Cache::forget('banners.discover');

        Inertia::flash('toast', ['type' => 'success', 'message' => __('banner.banners.updated')]);

        return redirect()->back();
    }

    /**
     * Toggle the active state of a banner.
     */
    public function toggleActive(int $id): RedirectResponse
    {
        Gate::authorize('banner.manage');

        $banner = Banner::findOrFail($id);
        $banner->update(['is_active' => ! $banner->is_active]);

        Cache::forget('banners.home');
        Cache::forget('banners.discover');

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $banner->is_active
                ? __('banner.banners.activated')
                : __('banner.banners.deactivated'),
        ]);

        return redirect()->back();
    }

    /**
     * Delete a banner and its associated image if stored locally.
     */
    public function destroy(int $id): RedirectResponse
    {
        Gate::authorize('banner.manage');

        $banner = Banner::findOrFail($id);

        // Remove local file if it's stored on the public disk
        /** @var string|null $rawUrl */
        $rawUrl = $banner->getRawOriginal('image_url');
        $this->deleteLocalImage($rawUrl);

        $banner->delete();

        Cache::forget('banners.home');
        Cache::forget('banners.discover');

        Inertia::flash('toast', ['type' => 'success', 'message' => __('banner.banners.deleted')]);

        return redirect()->back();
    }

    /**
     * Reorder banners given an array of { id, sort_order } objects.
     */
    public function reorder(Request $request): JsonResponse
    {
        Gate::authorize('banner.manage');

        $request->validate([
            'order' => ['required', 'array'],
            'order.*.id' => ['required', 'integer', 'exists:banners,id'],
            'order.*.sort_order' => ['required', 'integer', 'min:0'],
        ]);

        foreach ($request->input('order') as $item) {
            Banner::where('id', $item['id'])->update(['sort_order' => $item['sort_order']]);
        }

        Cache::forget('banners.home');
        Cache::forget('banners.discover');

        return response()->json(['status' => 'ok']);
    }

    /**
     * Delete a locally stored banner image from the public disk, ignoring external URLs.
     */
    private function deleteLocalImage(?string $rawUrl): void
    {
        if ($rawUrl === null || $rawUrl === '' || str_contains($rawUrl, '..')) {
            return;
        }

        if (! str_starts_with($rawUrl, 'http://') && ! str_starts_with($rawUrl, 'https://')) {
            Storage::disk('public')->delete(ltrim($rawUrl, '/'));

            return;
        }

        $appHost = parse_url((string) config('app.url'), PHP_URL_HOST);
        $urlHost = parse_url($rawUrl, PHP_URL_HOST);

        if ($appHost && $urlHost && strcasecmp($appHost, $urlHost) === 0 && str_contains($rawUrl, '/storage/')) {
            $relativePath = 'banners/'.basename((string) parse_url($rawUrl, PHP_URL_PATH));
            Storage::disk('public')->delete($relativePath);
        }
    }
}
