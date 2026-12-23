<?php

namespace App\Http\Controllers;

use App\Models\GuestBookingRequest;
use App\Models\Setting;
use App\Models\SiteAnalyticsEvent;
use App\Support\BookingEmailSender;
use App\Support\ReservationStatusUpdater;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

/**
 * Reservation page opened from the hotel's booking email. The signed link is
 * the access: anyone reading the hotel inbox can confirm, decline or message
 * the guest without the admin sign-in.
 */
class HotelReservationController extends Controller
{
    private const SOURCE = 'hotel_email_link';

    public function show(string $publicId): Response
    {
        $booking = $this->findBooking($publicId);

        return response()
            ->view('hotel.reservation', [
                'booking' => $booking,
                'setting' => Setting::query()->first(),
                'statusChoices' => $booking->adminStatusChoices(null, true),
                'statusUrl' => $booking->hotelActionUrl('status'),
                'messageUrl' => $booking->hotelActionUrl('message'),
            ])
            ->header('Referrer-Policy', 'no-referrer')
            ->header('X-Robots-Tag', 'noindex, nofollow')
            ->header('Cache-Control', 'private, no-store');
    }

    public function status(Request $request, string $publicId): RedirectResponse
    {
        $booking = $this->findBooking($publicId);

        $validated = $request->validate([
            'status' => ['required', Rule::in(array_keys($booking->adminStatusChoices(null)))],
            'admin_message' => ['nullable', 'string', 'max:5000'],
            'notify_guest' => ['sometimes', 'boolean'],
        ], [
            'status.in' => 'This reservation can no longer be changed to that status.',
        ]);

        $result = ReservationStatusUpdater::apply(
            $booking,
            $validated['status'],
            $validated['admin_message'] ?? null,
            $request->boolean('notify_guest', true),
            null,
            self::SOURCE,
        );

        return redirect()->to($booking->hotelReviewUrl())->with($result['type'], $result['message']);
    }

    public function message(Request $request, string $publicId): RedirectResponse
    {
        $booking = $this->findBooking($publicId);

        $validated = $request->validate([
            'message' => ['required', 'string', 'max:5000'],
        ], [
            'message.required' => 'Write a message for the guest.',
        ]);

        if (! filter_var(trim((string) $booking->guest_email), FILTER_VALIDATE_EMAIL)) {
            return redirect()->to($booking->hotelReviewUrl())
                ->with('error', 'This reservation has no guest email, so the message cannot be sent. Contact the guest by phone or WhatsApp.');
        }

        $sent = BookingEmailSender::sendGuestMessage($booking, trim($validated['message']));

        SiteAnalyticsEvent::create([
            'event_key' => 'booking_hotel_message_sent',
            'properties' => ['guest_email' => $sent, 'source' => self::SOURCE],
            'session_id' => null,
        ]);

        if (! $sent) {
            return redirect()->to($booking->hotelReviewUrl())
                ->withInput()
                ->with('warning', 'The message could not be emailed to '.$booking->guest_email.'. Please try again.');
        }

        $booking->update(['admin_message' => trim($validated['message'])]);

        return redirect()->to($booking->hotelReviewUrl())
            ->with('success', 'Message sent to '.$booking->guest_email.'.');
    }

    private function findBooking(string $publicId): GuestBookingRequest
    {
        return GuestBookingRequest::query()->with('room')->where('public_id', $publicId)->firstOrFail();
    }
}
