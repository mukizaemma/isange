<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Set when the super admin gives the account a staff/admin role. Without it the account cannot sign in to the admin.
            $table->timestamp('role_assigned_at')->nullable()->after('role');
            $table->foreignId('role_assigned_by')->nullable()->after('role_assigned_at');
            // Sessions started before this moment are signed out on their next request.
            $table->timestamp('force_logout_at')->nullable()->after('remember_token');
            // How the account was created: "discount" (guest discount code) or "website" (sign-up form).
            $table->string('signup_source', 20)->nullable()->after('role_assigned_by');
        });

        // Older guest accounts that used the discount flow.
        DB::table('users')
            ->where('role', User::ROLE_GUEST)
            ->where(function ($q) {
                $q->where('discount_unlock_count', '>', 0)
                    ->orWhereNotNull('last_discount_unlocked_at')
                    ->orWhereNotNull('email_otp_hash');
            })
            ->update(['signup_source' => User::SIGNUP_DISCOUNT]);

        // Existing admins could only get that role from the super admin, so keep them approved.
        // Staff ("0") is also the column default, so those accounts must be approved again.
        DB::table('users')
            ->where(function ($q) {
                $q->where('role', User::ROLE_ADMIN)
                    ->orWhereRaw('LOWER(email) = ?', [User::SUPER_ADMIN_EMAIL]);
            })
            ->update(['role_assigned_at' => now()]);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['role_assigned_at', 'role_assigned_by', 'signup_source', 'force_logout_at']);
        });
    }
};
