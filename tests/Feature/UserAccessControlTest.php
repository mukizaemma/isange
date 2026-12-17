<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureAccountIsAllowed;
use App\Models\User;
use App\Support\SpamProtection;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Tests\TestCase;

class UserAccessControlTest extends TestCase
{
    use DatabaseTransactions;

    private function makeUser(array $attributes = []): User
    {
        return User::create(array_merge([
            'name' => 'Test '.Str::random(5),
            'email' => 'access-'.Str::lower(Str::random(10)).'@example.com',
            'password' => Hash::make('secret-pass-123'),
            'role' => User::ROLE_GUEST,
        ], $attributes));
    }

    private function superAdmin(): User
    {
        $admin = User::whereRaw('LOWER(email) = ?', [User::SUPER_ADMIN_EMAIL])->first()
            ?? $this->makeUser(['email' => User::SUPER_ADMIN_EMAIL, 'role' => User::ROLE_ADMIN]);
        $admin->forceFill(['email_verified_at' => now(), 'role' => User::ROLE_ADMIN, 'role_assigned_at' => now(), 'force_logout_at' => null])->save();

        return $admin;
    }

    private function login(User $user)
    {
        return $this->post('/login', ['email' => $user->email, 'password' => 'secret-pass-123']);
    }

    public function test_staff_without_an_assigned_role_cannot_sign_in(): void
    {
        $user = $this->makeUser(['role' => User::ROLE_STAFF, 'email_verified_at' => now()]);

        $this->login($user)->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_unverified_staff_cannot_sign_in_and_gets_a_new_confirmation_link(): void
    {
        Notification::fake();
        $user = $this->makeUser(['role' => User::ROLE_ADMIN, 'role_assigned_at' => now()]);

        $this->login($user)->assertSessionHasErrors('email');
        $this->assertGuest();
        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_verified_staff_with_an_assigned_role_can_sign_in(): void
    {
        $user = $this->makeUser(['role' => User::ROLE_ADMIN, 'role_assigned_at' => now(), 'email_verified_at' => now()]);

        $this->login($user)->assertSessionHasNoErrors();
        $this->assertAuthenticatedAs($user);
    }

    public function test_guests_can_still_sign_in_on_the_website(): void
    {
        $user = $this->makeUser(['email_verified_at' => now()]);

        $this->login($user)->assertRedirect(route('booking.checkout'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_registration_needs_the_spam_check_and_sends_a_confirmation_email(): void
    {
        Notification::fake();
        $email = 'signup-'.Str::lower(Str::random(8)).'@example.com';
        $payload = [
            'name' => 'New Guest',
            'email' => $email,
            'password' => 'Secret-pass-123!',
            'password_confirmation' => 'Secret-pass-123!',
            'terms' => 'on',
        ];

        // A bot that fills the form instantly / without the hidden fields is refused.
        $this->post('/register', $payload)->assertSessionHasErrors();
        $this->assertDatabaseMissing('users', ['email' => $email]);

        $this->post('/register', $payload + SpamProtection::testFields())
            ->assertRedirect(route('verification.notice'));

        $user = User::where('email', $email)->firstOrFail();
        $this->assertSame(User::ROLE_GUEST, (string) $user->role);
        $this->assertSame(User::SIGNUP_WEBSITE, $user->signup_source);
        $this->assertNull($user->email_verified_at);
        Notification::assertSentTo($user, VerifyEmail::class, function (VerifyEmail $n) use ($user) {
            return str_contains($n->toMail($user)->actionUrl, '/account/confirm-email/');
        });
    }

    public function test_the_confirmation_link_works_without_signing_in(): void
    {
        $user = $this->makeUser(['role' => User::ROLE_STAFF]);
        $url = URL::temporarySignedRoute('account.verify-email', now()->addHour(), [
            'id' => $user->id,
            'hash' => sha1($user->email),
        ]);

        $this->get($url)->assertRedirect(route('login'));
        $this->assertNotNull($user->fresh()->email_verified_at);

        // Tampered link is rejected.
        $other = $this->makeUser();
        $this->get(str_replace('/'.$user->id.'/', '/'.$other->id.'/', $url))->assertForbidden();
        $this->assertNull($other->fresh()->email_verified_at);
    }

    public function test_super_admin_can_delete_all_unverified_accounts(): void
    {
        $admin = $this->superAdmin();
        $spam = $this->makeUser();
        $verified = $this->makeUser(['email_verified_at' => now()]);
        $approvedStaff = $this->makeUser(['role' => User::ROLE_STAFF, 'role_assigned_at' => now()]);

        $this->actingAs($admin)
            ->delete(route('admin.users.destroy-unverified'), ['confirm' => 'nope'])
            ->assertSessionHasErrors('confirm');
        $this->assertNotNull($spam->fresh());

        $this->actingAs($admin)
            ->delete(route('admin.users.destroy-unverified'), ['confirm' => 'DELETE'])
            ->assertRedirect(route('admin.users'));

        $this->assertNull($spam->fresh());
        $this->assertNotNull($verified->fresh());
        $this->assertNotNull($approvedStaff->fresh());
        $this->assertNotNull($admin->fresh());
    }

    public function test_only_the_super_admin_can_use_the_new_actions(): void
    {
        $admin = $this->makeUser(['role' => User::ROLE_ADMIN, 'role_assigned_at' => now(), 'email_verified_at' => now()]);
        $spam = $this->makeUser();

        $this->actingAs($admin)->delete(route('admin.users.destroy-unverified'), ['confirm' => 'DELETE']);
        $this->actingAs($admin)->post(route('admin.users.logout-all'));

        $this->assertNotNull($spam->fresh());
        $this->assertNull($spam->fresh()->force_logout_at);
    }

    public function test_forced_logout_ends_open_sessions(): void
    {
        $admin = $this->superAdmin();
        $user = $this->makeUser(['email_verified_at' => now()]);
        $oldToken = $user->remember_token;

        $this->actingAs($admin)->post(route('admin.users.logout', $user))->assertRedirect(route('admin.users'));
        $user->refresh();
        $this->assertNotNull($user->force_logout_at);
        $this->assertNotSame($oldToken, $user->remember_token);

        $this->actingAs($user)
            ->withSession([EnsureAccountIsAllowed::SESSION_KEY => now()->subMinute()->timestamp])
            ->get(route('guest.bookings'))
            ->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_sign_everyone_out_keeps_the_super_admin_signed_in(): void
    {
        $admin = $this->superAdmin();
        $user = $this->makeUser(['email_verified_at' => now()]);

        $this->actingAs($admin)
            ->withSession([EnsureAccountIsAllowed::SESSION_KEY => now()->subMinute()->timestamp])
            ->post(route('admin.users.logout-all'))
            ->assertRedirect(route('admin.users'));

        $this->assertNotNull($user->fresh()->force_logout_at);
        $this->assertNull($admin->fresh()->force_logout_at);
        $this->get(route('admin.users'))->assertOk();
    }

    public function test_assigning_and_removing_a_role(): void
    {
        $admin = $this->superAdmin();
        $user = $this->makeUser(['email_verified_at' => now()]);

        $this->actingAs($admin)->patch(route('admin.users.role', $user), ['role' => User::ROLE_ADMIN]);
        $user->refresh();
        $this->assertSame(User::ROLE_ADMIN, (string) $user->role);
        $this->assertNotNull($user->role_assigned_at);
        $this->assertSame($admin->id, (int) $user->role_assigned_by);

        $this->actingAs($admin)->patch(route('admin.users.role', $user), ['role' => User::ROLE_GUEST]);
        $user->refresh();
        $this->assertTrue($user->isGuest());
        $this->assertNull($user->role_assigned_at);
        $this->assertNotNull($user->force_logout_at);
    }

    public function test_a_signed_in_admin_who_loses_approval_is_signed_out(): void
    {
        $user = $this->makeUser(['role' => User::ROLE_ADMIN, 'email_verified_at' => now()]);

        $this->actingAs($user)->get(route('dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_users_page_separates_admin_accounts_from_discount_guests(): void
    {
        $admin = $this->superAdmin();
        $staff = $this->makeUser(['name' => 'Approved Staffer', 'role' => User::ROLE_STAFF, 'role_assigned_at' => now(), 'email_verified_at' => now()]);
        $pending = $this->makeUser(['name' => 'Pending Person', 'role' => User::ROLE_STAFF]);
        $discount = $this->makeUser(['name' => 'Discount Dana', 'signup_source' => User::SIGNUP_DISCOUNT]);
        $website = $this->makeUser(['name' => 'Website Wes', 'signup_source' => User::SIGNUP_WEBSITE]);

        $this->assertSame('Staff', $staff->accountType()['label']);
        $this->assertSame('Waiting for approval', $pending->accountType()['label']);
        $this->assertSame('Discount guest', $discount->accountType()['label']);
        $this->assertSame('Website sign-up', $website->accountType()['label']);

        $this->actingAs($admin)->get(route('admin.users'))
            ->assertOk()
            ->assertSee('Admin &amp; staff access', false)
            ->assertSee('Discount guests')
            ->assertSee('Discount Dana');

        $this->actingAs($admin)->get(route('admin.users', ['show' => 'discount']))
            ->assertOk()
            ->assertSee('Discount Dana')
            ->assertDontSee('Website Wes')
            ->assertDontSee('Approved Staffer');

        $this->actingAs($admin)->get(route('admin.users', ['show' => 'admin']))
            ->assertSee('Approved Staffer')
            ->assertDontSee('Discount Dana')
            ->assertDontSee('Pending Person');
    }

    public function test_discount_code_request_marks_the_account_as_a_discount_guest(): void
    {
        $promo = \App\Support\RoomDiscountPromotion::hasActivePromotion();
        if (! $promo) {
            $this->markTestSkipped('No active room discount in this database.');
        }
        $email = 'promo-'.Str::lower(Str::random(8)).'@example.com';

        $this->postJson(route('guest.discount.code.request'), ['email' => $email]);

        $this->assertSame(User::SIGNUP_DISCOUNT, User::where('email', $email)->value('signup_source'));
    }
}
