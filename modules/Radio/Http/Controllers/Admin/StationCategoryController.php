<?php

namespace Modules\Radio\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Radio\Http\Resources\CategoryResource;
use Modules\Radio\Models\RadioCategory;

class StationCategoryController extends Controller
{
    /**
     * Display a listing of categories.
     */
    public function index(): Response
    {
        $categories = RadioCategory::orderBy('name')->paginate(10);

        return Inertia::render('radio/Categories', [
            'categories' => CategoryResource::collection($categories),
        ]);
    }

    /**
     * Store a new category.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
        ]);

        $validated['slug'] = Str::slug($validated['name']);

        // Handle unique slug
        $original = $validated['slug'];
        $count = 1;
        while (RadioCategory::where('slug', $validated['slug'])->exists()) {
            $validated['slug'] = $original.'-'.$count++;
        }

        RadioCategory::create($validated);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Category created successfully.')]);

        return redirect()->back();
    }

    /**
     * Update category.
     */
    public function update(Request $request, int $id): RedirectResponse
    {
        $category = RadioCategory::findOrFail($id);
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
        ]);

        $validated['slug'] = Str::slug($validated['name']);

        // Handle unique slug
        $original = $validated['slug'];
        $count = 1;
        while (RadioCategory::where('slug', $validated['slug'])->where('id', '!=', $id)->exists()) {
            $validated['slug'] = $original.'-'.$count++;
        }

        $category->update($validated);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Category updated successfully.')]);

        return redirect()->back();
    }

    /**
     * Delete category.
     */
    public function destroy(int $id): RedirectResponse
    {
        Gate::authorize('radio.delete');

        $category = RadioCategory::findOrFail($id);
        $category->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Category deleted successfully.')]);

        return redirect()->back();
    }
}
