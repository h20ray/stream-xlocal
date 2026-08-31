<?php

namespace Modules\Radio\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Modules\Radio\Models\RadioNetwork;

class StationNetworkController extends Controller
{
    /**
     * Get a list of all radio networks.
     */
    public function index(Request $request): JsonResponse
    {
        $networks = RadioNetwork::orderBy('name')->get(['id', 'name', 'slug', 'description', 'website', 'logo_url']);

        return response()->json([
            'data' => $networks,
        ]);
    }

    /**
     * Store a newly created radio network.
     */
    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'website' => ['nullable', 'string', 'max:255'],
            'logo_url' => ['nullable', 'string', 'max:255'],
        ]);

        $slug = Str::slug($validated['name']);
        if (empty($slug)) {
            $slug = 'network-'.Str::random(6);
        }

        $original = $slug;
        $count = 1;
        while (RadioNetwork::where('slug', $slug)->exists()) {
            $slug = $original.'-'.$count++;
        }
        $validated['slug'] = $slug;

        $network = RadioNetwork::create($validated);

        if ($request->wantsJson()) {
            return response()->json([
                'message' => __('Network created successfully.'),
                'data' => $network,
            ], 201);
        }

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Network created successfully.')]);

        return redirect()->back();
    }
}
