<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Inquiry;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class InquiryController extends Controller
{
    public function index(Request $request): Response
    {
        $type = in_array(
            $request->string('type')->toString(),
            [Inquiry::TYPE_CONTACT, Inquiry::TYPE_PRO_REQUEST, Inquiry::TYPE_STATION_SUBMISSION],
            true
        )
            ? $request->string('type')->toString()
            : null;
        $status = in_array($request->string('status')->toString(), [Inquiry::STATUS_NEW, Inquiry::STATUS_READ, Inquiry::STATUS_ARCHIVED], true)
            ? $request->string('status')->toString()
            : null;

        $inquiries = Inquiry::query()
            ->with('user:id,name')
            ->when($type !== null, fn ($query) => $query->ofType($type))
            ->when($status !== null, fn ($query) => $query->where('status', $status))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return Inertia::render('admin/inquiries/Index', [
            'inquiries' => $inquiries,
            'filters' => [
                'type' => $type ?? 'all',
                'status' => $status ?? 'all',
            ],
            'counts' => [
                'new' => Inquiry::where('status', Inquiry::STATUS_NEW)->count(),
            ],
        ]);
    }

    public function updateStatus(Request $request, Inquiry $inquiry): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:'.implode(',', [
                Inquiry::STATUS_NEW,
                Inquiry::STATUS_READ,
                Inquiry::STATUS_ARCHIVED,
            ])],
        ]);

        $inquiry->update(['status' => $validated['status']]);

        return back();
    }
}
