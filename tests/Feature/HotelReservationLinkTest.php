<?php

namespace Tests\Feature;

use App\Models\GuestBookingRequest;
use App\Models\Room;
use App\Models\Setting;
use App\Support\BookingEmailSender;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class HotelReservationLinkTest extends TestCase
{
    use DatabaseTransactions;

    private Room $room;

    protected function setUp(): void
    {
        parent::setUp();

        Carbon::setTestNow('2026-10-30 08:00:00');
        Http::fake(['api.resend.com/*' => Http::response(['id' => 'email_test'], 200)]);
        config([
            'services.resend.key' => 'test-key',
            'services.booking_notification.to' => 'frontdesk@example.com',
            'mail.from.address' => 'bookings@example.com',
            'mail.from.name' => 'Isange',
        ]);

        if (! Setting::query()->exists()) {
            Setting::forceCreate(['company' => 'Isange', 'email' => 'hotel@example.com', 'logo' => 'logo.png']);
        }

        $this->room = Room::forceCreate([
            'roomName' => 'Hotel Link Room '.uniqid(),
            'category' => 'double',
            'accommodation_type' => Room::TYPE_ROOM,
            'slug' => 'hotel-link-'.uniqid(),
            'image' => 'room.jpg',
            'description' => 'A room.',
            'price' => 100,
            'status' => 'active',
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_hotel_email_carries_a_link_that_opens_the_reservation_without_signing_in(): void
    {
        $booking = $this->booking();

        $this->assertTrue(BookingEmailSender::sendHotelNotification($booking));

        $link = null;
        Http::assertSent(function ($request) use (&$link) {
            if (($request->data()['to'] ?? []) !== ['frontdesk@example.com']) {
                return false;
            }
            preg_match('~https?://\S+/hotel/reservation/\S+~', (string) $request->data()['text'], $m);
            $link = $m[0] ?? null;

            return $link !== null && str_contains($request->data()['text'], 'Booking body');
        });

        $this->assertGuest();
        $this->get($link)
            ->assertOk()
            ->assertSee('Reservation #'.$booking->public_id)
            ->assertSee($booking->guest_name)
            ->assertSee('Confirm')
            ->assertHeader('Referrer-Policy', 'no-referrer');
    }

    public function test_the_link_cannot_be_guessed_or_altered(): void
    {
        $booking = $this->booking();
        $other = $this->booking();

        $this->get('/hotel/reservation/'.$booking->public_id)->assertForbidden();

        $tampered = str_replace('/'.$booking->public_id.'?', '/'.$other->public_id.'?', $booking->hotelReviewUrl());
        $this->get($tampered)->assertForbidden();

        $this->post('/hotel/reservation/'.$booking->public_id.'/status', ['status' => 'confirmed'])->assertForbidden();
        $this->assertSame(GuestBookingRequest::STATUS_PENDING, $booking->fresh()->status);
    }

    public function test_the_link_expires_30_days_after_check_out(): void
    {
        $booking = $this->booking(['check_in' => '2027-01-10', 'check_out' => '2027-01-12']);
        $url = $booking->hotelReviewUrl();

        Carbon::setTestNow('2027-02-11 23:00:00');
        $this->get($url)->assertOk();

        Carbon::setTestNow('2027-02-12 00:00:01');
        $this->get($url)->assertForbidden();
    }

    public function test_hotel_can_confirm_from_the_link_and_the_guest_is_emailed(): void
    {
        $booking = $this->booking();

        $this->post($booking->hotelActionUrl('status'), [
            'status' => GuestBookingRequest::STATUS_CONFIRMED,
            'admin_message' => 'Your room faces the volcanoes.',
            'notify_guest' => '1',
        ])->assertRedirect()->assertSessionHas('success');

        $booking->refresh();
        $this->assertSame(GuestBookingRequest::STATUS_CONFIRMED, $booking->status);
        $this->assertNotNull($booking->confirmed_at);
        $this->assertSame('Your room faces the volcanoes.', $booking->admin_message);

        Http::assertSent(fn ($request) => ($request->data()['to'] ?? []) === [$booking->guest_email]
            && str_contains((string) $request->data()['subject'], 'Your reservation is confirmed')
            && str_contains((string) $request->data()['text'], 'Your room faces the volcanoes.'));

        $this->get($booking->hotelReviewUrl())->assertOk()->assertSee('No show')->assertDontSee('Fully booked');
    }

    public function test_hotel_can_send_the_guest_a_message_without_changing_the_status(): void
    {
        $booking = $this->booking();

        $this->post($booking->hotelActionUrl('message'), ['message' => 'What time will you arrive?'])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(GuestBookingRequest::STATUS_PENDING, $booking->fresh()->status);
        Http::assertSent(fn ($request) => ($request->data()['to'] ?? []) === [$booking->guest_email]
            && ($request->data()['reply_to'] ?? null) === Setting::query()->first()->email
            && str_contains((string) $request->data()['text'], 'What time will you arrive?'));
    }

    public function test_a_closed_reservation_cannot_be_changed_from_the_link(): void
    {
        $booking = $this->booking(['status' => GuestBookingRequest::STATUS_CANCELED_BY_GUEST]);

        $this->get($booking->hotelReviewUrl())->assertOk()->assertSee('can no longer be changed');

        $this->post($booking->hotelActionUrl('status'), ['status' => GuestBookingRequest::STATUS_CONFIRMED])
            ->assertSessionHasErrors('status');
        $this->assertSame(GuestBookingRequest::STATUS_CANCELED_BY_GUEST, $booking->fresh()->status);
    }

    public function test_after_check_in_the_link_cannot_cancel_like_a_regular_admin(): void
    {
        $booking = $this->booking(['status' => GuestBookingRequest::STATUS_CONFIRMED]);
        Carbon::setTestNow('2026-11-10 09:00:00');

        $this->post($booking->hotelActionUrl('status'), ['status' => GuestBookingRequest::STATUS_CANCELED_BY_HOTEL])
            ->assertSessionHasErrors('status');
        $this->assertSame(GuestBookingRequest::STATUS_CONFIRMED, $booking->fresh()->status);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function booking(array $overrides = []): GuestBookingRequest
    {
        do {
            $ref = (string) random_int(1000, 9999);
        } while (GuestBookingRequest::query()->where('public_id', $ref)->exists());

        return GuestBookingRequest::create(array_merge([
            'public_id' => $ref,
            'room_id' => $this->room->id,
            'check_in' => '2026-11-10',
            'check_out' => '2026-11-12',
            'guest_name' => 'Aline Uwase',
            'guest_phone' => '+250788000111',
            'guest_email' => 'aline-'.uniqid().'@example.com',
            'guest_country' => 'Rwanda',
            'fulfillment_choice' => 'email',
            'payment_method' => 'pay_at_hotel',
            'total_usd' => 200,
            'adults' => 2,
            'children' => 0,
            'status' => GuestBookingRequest::STATUS_PENDING,
            'message_body' => 'Booking body',
        ], $overrides))->load('room');
    }
}
