<?php

namespace Tests\Feature;

use App\Models\GuestBookingRequest;
use App\Models\PageHeader;
use App\Models\Room;
use App\Models\Setting;
use App\Support\FrontendPageCache;
use App\Support\PageContent;
use App\Support\SpamProtection;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class HomeBookingFormTest extends TestCase
{
    use DatabaseTransactions;

    private Room $room;

    protected function setUp(): void
    {
        parent::setUp();

        Http::fake(['api.resend.com/*' => Http::response(['id' => 'email_test'], 200)]);
        Cache::forget(FrontendPageCache::HOME_PAGE_DATA);

        if (! Setting::query()->exists()) {
            Setting::forceCreate(['company' => 'Isange', 'email' => 'hotel@example.com', 'logo' => 'logo.png']);
        }

        $this->room = Room::forceCreate([
            'roomName' => 'Home Form Room '.uniqid(),
            'category' => 'double',
            'accommodation_type' => Room::TYPE_ROOM,
            'slug' => 'home-form-'.uniqid(),
            'image' => 'room.jpg',
            'description' => 'A room.',
            'price' => 100,
            'max_guests' => 2,
            'status' => 'active',
        ]);
    }

    public function test_home_page_shows_the_booking_bar_reasons_and_request_form(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('Check dates &amp; book direct', false)
            ->assertSee('Best Direct Rate')
            ->assertSee('Request Your Stay')
            ->assertSee('name="guest_email"', false)
            ->assertSee('Sleeps up to 2 guests');
    }

    public function test_home_form_is_rejected_without_a_valid_email(): void
    {
        $before = GuestBookingRequest::count();

        foreach (['', 'john@gmail', 'john..doe@gmail.com', 'not-an-email'] as $email) {
            $this->from('/')
                ->post(route('booking.checkout.store'), $this->payload(['guest_email' => $email]))
                ->assertRedirect('/')
                ->assertSessionHasErrors('guest_email');
        }

        $this->assertSame($before, GuestBookingRequest::count());
    }

    public function test_valid_home_form_creates_a_pending_booking_request(): void
    {
        $before = GuestBookingRequest::count();

        $this->post(route('booking.checkout.store'), $this->payload())
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $this->assertSame($before + 1, GuestBookingRequest::count());
        $booking = GuestBookingRequest::query()->latest('id')->first();
        $this->assertSame('guest@example.com', $booking->guest_email);
        $this->assertSame($this->room->id, (int) $booking->room_id);
        $this->assertSame(2, (int) $booking->adults);
    }

    public function test_home_form_checks_dates_and_room_capacity(): void
    {
        $this->from('/')
            ->post(route('booking.checkout.store'), $this->payload(['check_in' => now()->subDay()->toDateString()]))
            ->assertSessionHasErrors('check_in');

        $this->from('/')
            ->post(route('booking.checkout.store'), $this->payload(['adults' => 3]))
            ->assertSessionHasErrors('cart_json');
    }

    public function test_checkout_now_requires_an_email_even_for_whatsapp(): void
    {
        $this->from(route('booking.checkout'))
            ->post(route('booking.checkout.store'), $this->payload([
                'guest_email' => '',
                'pay_at_hotel_channel' => 'whatsapp',
                'guest_phone' => '+250785000000',
            ]))
            ->assertSessionHasErrors('guest_email');
    }

    public function test_a_list_saved_in_admin_replaces_the_default_list(): void
    {
        $headers = collect([
            'home' => new PageHeader([
                'page_key' => 'home',
                'sections_json' => ['why_cards' => [['icon' => 'fa-leaf', 'title' => 'Only card', 'text' => 'Kept']]],
            ]),
        ]);

        $sections = PageContent::get('home', $headers)['sections'];

        $this->assertCount(1, $sections['why_cards']);
        $this->assertSame('Only card', $sections['why_cards'][0]['title']);
        $this->assertNotEmpty($sections['highlights']);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            '_from' => 'home',
            'room_id' => $this->room->id,
            'check_in' => now()->addDays(10)->toDateString(),
            'check_out' => now()->addDays(12)->toDateString(),
            'adults' => 2,
            'children' => 0,
            'guest_first_name' => 'Test',
            'guest_last_name' => 'Guest',
            'guest_email' => 'guest@example.com',
            'payment_method' => 'pay_at_hotel',
            'pay_at_hotel_channel' => 'email',
            'terms_accepted' => '1',
        ], SpamProtection::testFields(), $overrides);
    }
}
