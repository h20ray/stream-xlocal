<?php

namespace App\Http\Controllers;

use App\Models\Inquiry;
use App\Services\SeoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;

class ProController extends Controller
{
    public function show(): Response
    {
        SeoService::forStaticPage(
            'xLocal Pro',
            'Unlock premium promotion, custom aliases, advanced analytics, and priority support for your radio station with xLocal Pro.',
            'pro',
        );

        return Inertia::render('front/Pro');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255'],
            'station_name' => ['required', 'string', 'max:160'],
            'message' => ['nullable', 'string', 'max:5000'],
        ]);

        Inquiry::create([
            ...$validated,
            'message' => $validated['message'] ?? '',
            'type' => Inquiry::TYPE_PRO_REQUEST,
            'user_id' => Auth::id(),
        ]);

        return redirect()->route('contact.thanks');
    }
}
