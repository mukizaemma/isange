<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GuestBookingRequest;
use App\Models\GuestDiningSubmission;
use App\Models\SiteAnalyticsEvent;
use App\Support\ReservationStatusUpdater;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class GuestInsightsController extends Controller
{
    public function index(): View
    {
        $eventTotals = SiteAnalyticsEvent::query()
            ->selectRaw('event_key, COUNT(*) as total')
            ->groupBy('event_key')
            ->orderByDesc('total')
            ->get();

        $bookingRequests = GuestBookingRequest::query()->with('room')->latest()->limit(100)->get();
        $diningSubmissions = GuestDiningSubmission::query()->latest()->limit(100)->get();

        $paymentMethodTotals = GuestBookingRequest::query()
            ->selectRaw('COALESCE(payment_method, fulfillment_choice) as method, COUNT(*) as total')
            ->groupBy('method')
            ->orderByDesc('total')
            ->get();

        $monthlyPaymentReport = GuestBookingRequest::query()
            ->selectRaw('DATE_FORMAT(created_at, "%Y-%m") as month, payment_method, COUNT(*) as total')
            ->whereNotNull('payment_method')
            ->groupBy('month', 'payment_method')
            ->orderByDesc('month')
            ->limit(24)
            ->get();

        return view('admin.guest-insights', compact(
            'eventTotals',
            'bookingRequests',
            'diningSubmissions',
            'paymentMethodTotals',
            'monthlyPaymentReport',
        ));
    }

    public function updateBookingStatus(Request $request, string $publicId): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', Rule::in(array_merge(GuestBookingRequest::REVIEWABLE_STATUSES, [GuestBookingRequest::STATUS_CANCELED_BY_HOTEL]))],
            'admin_message' => ['nullable', 'string', 'max:5000'],
            'notify_guest' => ['sometimes', 'boolean'],
        ]);

        $booking = GuestBookingRequest::query()->with('room')->where('public_id', $publicId)->firstOrFail();
        $result = ReservationStatusUpdater::apply(
            $booking,
            $validated['status'],
            array_key_exists('admin_message', $validated) ? $validated['admin_message'] : null,
            $request->boolean('notify_guest', true),
            $request->user(),
            'guest_insights',
            keepMessageWhenMissing: ! array_key_exists('admin_message', $validated),
        );

        return back()->with($result['type'], $result['message']);
    }
}
