<?php

namespace App\Support;

use App\Models\GuestBookingRequest;
use App\Models\SiteAnalyticsEvent;
use App\Models\User;

/**
 * Applies a hotel decision to a reservation and emails the guest. Used by the
 * admin screens and by the link in the hotel's notification email.
 */
final class ReservationStatusUpdater
{
    /**
     * @param  bool  $keepMessageWhenMissing  Keep the stored message when none was sent with the request.
     * @return array{type: string, message: string}|array{type: 'error', message: string}
     */
    public static function apply(
        GuestBookingRequest $booking,
        string $newStatus,
        ?string $adminMessage,
        bool $notifyGuest,
        ?User $actor,
        string $source,
        bool $keepMessageWhenMissing = false,
    ): array {
        $statusError = $booking->adminStatusError($newStatus, $actor);
        if ($statusError !== null) {
            return ['type' => 'error', 'message' => $statusError];
        }

        $now = now();
        $booking->update([
            'status' => $newStatus,
            'admin_message' => $keepMessageWhenMissing && $adminMessage === null
                ? $booking->admin_message
                : ($adminMessage ?: null),
            'reviewed_at' => $now,
            'confirmed_at' => $newStatus === GuestBookingRequest::STATUS_CONFIRMED ? $now : $booking->confirmed_at,
            'canceled_at' => $newStatus === GuestBookingRequest::STATUS_CANCELED_BY_HOTEL ? $now : $booking->canceled_at,
        ]);
        $booking->refresh();

        $emailSent = false;
        $hasGuestEmail = (bool) filter_var(trim((string) $booking->guest_email), FILTER_VALIDATE_EMAIL);

        if ($notifyGuest && $hasGuestEmail) {
            $emailSent = BookingEmailSender::sendGuestStatusUpdate($booking, $newStatus);
        }

        SiteAnalyticsEvent::create([
            'event_key' => 'booking_admin_status_updated',
            'properties' => [
                'status' => $newStatus,
                'fulfillment' => $booking->fulfillment_choice,
                'guest_email' => $emailSent,
                'source' => $source,
            ],
            'session_id' => null,
        ]);

        $label = GuestBookingRequest::statusLabel($newStatus);

        if ($notifyGuest && $hasGuestEmail && ! $emailSent) {
            return ['type' => 'warning', 'message' => "Booking marked as {$label}, but the notification email could not be sent to the guest."];
        }

        if ($notifyGuest && $hasGuestEmail) {
            return ['type' => 'success', 'message' => "Booking marked as {$label} and email sent to {$booking->guest_email}."];
        }

        if ($notifyGuest) {
            return ['type' => 'success', 'message' => "Booking marked as {$label}. No guest email on file, so no notification was sent."];
        }

        return ['type' => 'success', 'message' => "Booking marked as {$label}."];
    }
}
