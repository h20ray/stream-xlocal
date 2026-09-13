<?php

namespace App\Http\Controllers;

use App\Models\Inquiry;
use App\Services\SeoService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Inertia\Inertia;
use Inertia\Response;

class ContactController extends Controller
{
    public function show(): Response
    {
        SeoService::forStaticPage(
            'Contact',
            'Get in touch with the xLocal team. Send us your questions, feedback, or station partnership requests and we will get back to you.',
            'contact',
        );

        return Inertia::render('front/Contact', [
            'authName' => Auth::user()?->name,
            'authEmail' => Auth::user()?->email,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:255'],
            'message' => ['required', 'string', 'min:10', 'max:5000'],
        ]);

        $inquiry = Inquiry::create([
            ...$validated,
            'type' => Inquiry::TYPE_CONTACT,
            'user_id' => Auth::id(),
        ]);

        $this->notifyAdmin($inquiry);

        return redirect()->route('contact.thanks');
    }

    public function thanks(): Response
    {
        SeoService::forStaticPage(
            'Message received',
            'Thank you for contacting the xLocal team. We have received your message and will get back to you soon.',
            'contact/thanks',
            'noindex, follow',
        );

        return Inertia::render('front/ContactThanks');
    }

    /**
     * Best-effort email notification to the site operator. Delivery problems
     * are logged but never fail the visitor's submission.
     */
    protected function notifyAdmin(Inquiry $inquiry): void
    {
        $recipient = config('mail.from.address');

        if (empty($recipient)) {
            return;
        }

        try {
            Mail::raw(
                "New contact message from {$inquiry->name} <{$inquiry->email}>:\n\n{$inquiry->message}",
                function ($message) use ($recipient, $inquiry): void {
                    $message->to($recipient)
                        ->subject("[xLocal] New contact message from {$inquiry->name}");
                },
            );
        } catch (\Throwable $e) {
            Log::warning('Failed to send contact notification email', [
                'inquiry_id' => $inquiry->id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
