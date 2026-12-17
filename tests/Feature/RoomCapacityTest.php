<?php

namespace Tests\Feature;

use App\Models\GuestBookingRequest;
use App\Models\Room;
use App\Models\Setting;
use App\Support\SpamProtection;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RoomCapacityTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        Http::fake([
            'api.resend.com/*' => Http::response(['id' => 'email_test'], 200),
        ]);
        config([
            'services.resend.key' => 'test-key',
            'services.booking_notification.to' => 'frontdesk@example.com',
            'mail.from.address' => 'bookings@example.com',
        ]);

        if (! Setting::query()->exists()) {
            Setting::forceCreate([
                'company' => 'Isange',
                'email' => 'hotel@example.com',
                'logo' => 'logo.png',
            ]);
        }
    }

    public function test_checkout_rejects_more_guests_than_the_room_sleeps(): void
    {
        $room = $this->room(2);
        $before = GuestBookingRequest::count();

        $this->from(route('booking.checkout'))
            ->post(route('booking.checkout.store'), $this->checkoutPayload([$room], adults: 2, children: 1))
            ->assertRedirect(route('booking.checkout'))
            ->assertSessionHasErrors('cart_json');

        $this->assertSame($before, GuestBookingRequest::count());
    }

    public function test_checkout_accepts_a_party_that_fits_across_the_chosen_rooms(): void
    {
        $rooms = [$this->room(2), $this->room(2)];
        $before = GuestBookingRequest::count();

        $this->post(route('booking.checkout.store'), $this->checkoutPayload($rooms, adults: 3, children: 1))
            ->assertSessionHasNoErrors();

        $this->assertSame($before + 1, GuestBookingRequest::count());
    }

    public function test_capacity_limits_add_up_and_unset_limits_are_skipped(): void
    {
        $small = $this->room(2, maxAdults: 2);
        $large = $this->room(4, maxAdults: 3);
        $unset = $this->room(null);

        $this->assertNull(Room::partyCapacityError([$small], 1, 1));
        $this->assertStringContainsString('up to 2 guests', Room::partyCapacityError([$small], 2, 1));
        $this->assertNull(Room::partyCapacityError([$small, $large], 4, 2));
        $this->assertStringContainsString('up to 6 guests', Room::partyCapacityError([$small, $large], 5, 2));
        $this->assertStringContainsString('up to 5 adults', Room::partyCapacityError([$small, $large], 6, 0));
        $this->assertNull(Room::partyCapacityError([$small, $unset], 3, 0));
    }

    private function room(?int $maxGuests, ?int $maxAdults = null): Room
    {
        return Room::forceCreate([
            'roomName' => 'Capacity Room '.uniqid(),
            'category' => 'double',
            'accommodation_type' => Room::TYPE_ROOM,
            'slug' => 'capacity-'.uniqid(),
            'image' => 'room.jpg',
            'description' => 'A room.',
            'price' => 100,
            'max_guests' => $maxGuests,
            'maxAdults' => $maxAdults,
            'status' => 'active',
        ]);
    }

    /**
     * @param  list<Room>  $rooms
     * @return array<string, mixed>
     */
    private function checkoutPayload(array $rooms, int $adults, int $children): array
    {
        $checkIn = now()->addDays(10)->toDateString();
        $checkOut = now()->addDays(12)->toDateString();

        $cart = [
            'rooms' => array_map(fn (Room $room) => [
                'room_id' => $room->id,
                'check_in' => $checkIn,
                'check_out' => $checkOut,
                'adults' => $adults,
                'children' => $children,
            ], $rooms),
            'experiences' => [],
        ];

        return array_merge([
            'cart_json' => json_encode($cart),
            'guest_first_name' => 'Test',
            'guest_last_name' => 'Guest',
            'guest_email' => 'guest@example.com',
            'payment_method' => 'pay_at_hotel',
            'pay_at_hotel_channel' => 'email',
            'terms_accepted' => '1',
        ], SpamProtection::testFields());
    }
}
