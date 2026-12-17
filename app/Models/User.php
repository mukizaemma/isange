<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Laravel\Jetstream\HasProfilePhoto;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasApiTokens;
    use HasFactory;
    use HasProfilePhoto;
    use Notifiable;
    use TwoFactorAuthenticatable;

    public const ROLE_STAFF = '0';

    public const ROLE_ADMIN = '1';

    public const ROLE_GUEST = 'guest';

    public const SIGNUP_DISCOUNT = 'discount';

    public const SIGNUP_WEBSITE = 'website';

    public const SUPER_ADMIN_EMAIL = 'admin@iremetech.com';

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'role_assigned_at',
        'role_assigned_by',
        'signup_source',
        'force_logout_at',
        'email_verified_at',
        'marketing_opt_in',
        'marketing_consented_at',
        'marketing_unsubscribe_token',
        'email_otp_hash',
        'email_otp_expires_at',
        'email_otp_attempts',
        'discount_unlock_count',
        'last_discount_unlocked_at',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_recovery_codes',
        'two_factor_secret',
        'email_otp_hash',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'role_assigned_at' => 'datetime',
        'force_logout_at' => 'datetime',
        'marketing_opt_in' => 'boolean',
        'marketing_consented_at' => 'datetime',
        'email_otp_expires_at' => 'datetime',
        'last_discount_unlocked_at' => 'datetime',
    ];

    protected $appends = [
        'profile_photo_url',
    ];

    public function foodorders()
    {
        return $this->hasMany(Foodorder::class);
    }

    public function isSuperAdmin(): bool
    {
        return strtolower((string) $this->email) === self::SUPER_ADMIN_EMAIL;
    }

    public function isAdmin(): bool
    {
        return (string) $this->role === self::ROLE_ADMIN;
    }

    public function isGuest(): bool
    {
        return (string) $this->role === self::ROLE_GUEST;
    }

    public function hasUnlockedDiscount(): bool
    {
        return $this->isGuest()
            && $this->email_verified_at !== null
            && (int) session('guest_discount_unlocked_user_id') === (int) $this->id
            && (int) session('guest_discount_expires_at') > now()->timestamp;
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(GuestBookingRequest::class);
    }

    public function updateRecipients(): HasMany
    {
        return $this->hasMany(GuestUpdateRecipient::class);
    }

    /** Staff or admin role given by the super admin (guests are website customers). */
    public function hasStaffRole(): bool
    {
        return in_array((string) $this->role, [self::ROLE_STAFF, self::ROLE_ADMIN], true);
    }

    public function roleIsApproved(): bool
    {
        return $this->isSuperAdmin() || ($this->hasStaffRole() && $this->role_assigned_at !== null);
    }

    /**
     * Why this account may not sign in to the staff area, or null when it may.
     * Guests (website customers) are not affected: they never reach the admin.
     */
    public function staffLoginBlockReason(): ?string
    {
        if ($this->isSuperAdmin() || $this->isGuest()) {
            return null;
        }
        if ($this->email_verified_at === null) {
            return 'Please confirm your email address first. We have sent you a new confirmation link.';
        }
        if (! $this->roleIsApproved()) {
            return 'Your account is waiting for the administrator to assign you a role. You can sign in once that is done.';
        }

        return null;
    }

    /** Sign the account out everywhere: open sessions on their next request, and "remember me" cookies. */
    public function forceLogout(): void
    {
        $this->forceFill([
            'force_logout_at' => now(),
            'remember_token' => \Illuminate\Support\Str::random(60),
        ])->save();
    }

    /** "admin", "pending" (staff/admin role not approved yet) or "guest". */
    public function accessGroup(): string
    {
        if ($this->roleIsApproved()) {
            return 'admin';
        }

        return $this->hasStaffRole() ? 'pending' : 'guest';
    }

    /** @return array{label: string, badge: string, hint: string} */
    public function accountType(): array
    {
        if ($this->isSuperAdmin()) {
            return ['label' => 'Super admin', 'badge' => 'bg-dark', 'hint' => 'Full admin access'];
        }

        return match ($this->accessGroup()) {
            'admin' => ['label' => $this->isAdmin() ? 'Admin access' : 'Staff', 'badge' => 'bg-success', 'hint' => 'Approved by the super admin'],
            'pending' => ['label' => 'Waiting for approval', 'badge' => 'bg-warning text-dark', 'hint' => 'Cannot sign in to the admin yet'],
            default => match ($this->signup_source) {
                self::SIGNUP_DISCOUNT => ['label' => 'Discount guest', 'badge' => 'bg-info text-dark', 'hint' => 'Created when requesting the guest discount'],
                self::SIGNUP_WEBSITE => ['label' => 'Website sign-up', 'badge' => 'bg-secondary', 'hint' => 'Created on the sign-up form'],
                default => ['label' => 'Guest', 'badge' => 'bg-secondary', 'hint' => 'Website guest (older account)'],
            },
        };
    }

    public function canManageUsers(): bool
    {
        return $this->isSuperAdmin();
    }

    public function roleLabel(): string
    {
        return $this->isAdmin() ? 'Admin' : ($this->isGuest() ? 'Guest' : 'Staff');
    }
}
