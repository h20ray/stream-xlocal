<?php

namespace App\Http\Controllers;

use App\Models\Inquiry;
use App\Services\SeoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;
use Modules\Radio\DTO\StreamDetection;
use Modules\Radio\Services\Stream\StreamTypeDetector;
use Modules\Radio\Services\UrlSafetyGuard;

class StationSubmissionController extends Controller
{
    public function __construct(
        protected StreamTypeDetector $detector,
        protected UrlSafetyGuard $urlSafety,
    ) {}

    /**
     * Show the "list your radio station" onboarding page.
     */
    public function show(): Response
    {
        SeoService::forStaticPage(
            'List your radio station',
            'Add your radio station to xLocal for free. Submit your stream URL, get verified, and reach thousands of Indonesian listeners.',
            'for-radio-owners',
        );

        return Inertia::render('front/ForRadioOwners', [
            'authName' => Auth::user()?->name,
            'authEmail' => Auth::user()?->email,
        ]);
    }

    /**
     * Handle a station submission from a radio owner.
     *
     * The submitted stream URL is probed live (bounded header probe) so the
     * owner gets immediate feedback and admins receive a pre-validated lead.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255'],
            'station_name' => ['required', 'string', 'max:160'],
            'stream_url' => ['required', 'url', 'max:255', 'starts_with:http://,https://'],
            'message' => ['nullable', 'string', 'max:2000'],
        ]);

        $meta = $this->fingerprintStream($validated['stream_url']);

        Inquiry::create([
            ...$validated,
            'message' => $validated['message'] ?? '',
            'type' => Inquiry::TYPE_STATION_SUBMISSION,
            'user_id' => Auth::id(),
            'meta' => $meta,
        ]);

        return redirect()->route('contact.thanks');
    }

    /**
     * Probe the submitted stream URL and build the admin-facing summary.
     *
     * @return array<string, mixed>
     */
    protected function fingerprintStream(string $url): array
    {
        if (! $this->urlSafety->isAllowed($url)) {
            return ['reachable' => false, 'note' => 'blocked_url'];
        }

        try {
            /** @var StreamDetection $detection */
            $detection = $this->detector->detect($url);
        } catch (\Throwable) {
            return ['reachable' => false, 'note' => 'probe_failed'];
        }

        return [
            'reachable' => $detection->isReachable,
            'server' => $detection->server,
            'provider_hint' => $detection->providerHint,
            'stream_type' => $detection->isHls ? 'hls' : ($detection->isPlaylist ? 'playlist' : 'icy'),
            'resolved_url' => $detection->resolvedUrl,
            'codec' => $detection->codec,
            'bitrate' => $detection->bitrate,
            'detected_name' => $detection->name,
            'is_hls' => $detection->isHls,
        ];
    }
}
