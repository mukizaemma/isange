<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UserManagementController extends Controller
{
    public function index(Request $request)
    {
        $all = User::query()
            ->orderByRaw('email_verified_at IS NULL')
            ->orderBy('name')
            ->get();

        // Tabs: admin & staff / waiting for approval / discount guests / other guests.
        $groups = [
            'admin' => $all->filter(fn (User $u) => $u->accessGroup() === 'admin'),
            'pending' => $all->filter(fn (User $u) => $u->accessGroup() === 'pending'),
            'discount' => $all->filter(fn (User $u) => $u->accessGroup() === 'guest' && $u->signup_source === User::SIGNUP_DISCOUNT),
            'guests' => $all->filter(fn (User $u) => $u->accessGroup() === 'guest' && $u->signup_source !== User::SIGNUP_DISCOUNT),
        ];
        $show = $request->query('show', 'all');
        if (! array_key_exists($show, $groups)) {
            $show = 'all';
        }
        $users = $show === 'all' ? $all : $groups[$show];
        $counts = ['all' => $all->count()] + array_map(fn ($g) => $g->count(), $groups);

        $deletableUnverified = $this->unverifiedQuery()->count();

        return view('admin.users', compact('users', 'deletableUnverified', 'show', 'counts'));
    }

    /**
     * Unverified accounts that "Delete all unverified" removes. Kept: the super admin,
     * the person signed in, and accounts already given a staff/admin role.
     */
    private function unverifiedQuery()
    {
        return User::query()
            ->whereNull('email_verified_at')
            ->whereRaw('LOWER(email) <> ?', [User::SUPER_ADMIN_EMAIL])
            ->where('id', '<>', auth()->id())
            ->whereNull('role_assigned_at');
    }

    public function destroyUnverified(Request $request)
    {
        $request->validate(['confirm' => ['required', 'in:DELETE']], [
            'confirm.in' => 'Type DELETE to confirm.',
            'confirm.required' => 'Type DELETE to confirm.',
        ]);

        $count = 0;
        $this->unverifiedQuery()->chunkById(200, function ($users) use (&$count) {
            foreach ($users as $user) {
                $user->delete();
                $count++;
            }
        });

        return redirect()->route('admin.users')->with('success', $count.' unverified '.($count === 1 ? 'account was' : 'accounts were').' deleted.');
    }

    public function forceLogout(User $user)
    {
        if ($user->id === auth()->id()) {
            return redirect()->route('admin.users')->with('error', 'Use the normal sign out for your own account.');
        }

        $user->forceLogout();

        return redirect()->route('admin.users')->with('success', $user->name.' has been signed out of every device.');
    }

    public function forceLogoutAll()
    {
        $count = 0;
        User::query()->where('id', '<>', auth()->id())->chunkById(200, function ($users) use (&$count) {
            foreach ($users as $user) {
                $user->forceLogout();
                $count++;
            }
        });

        return redirect()->route('admin.users')->with('success', 'Everyone except you has been signed out ('.$count.' accounts).');
    }

    public function verify(User $user)
    {
        $user->email_verified_at = now();
        $user->save();

        return redirect()->route('admin.users')->with('success', $user->name.' has been marked as verified.');
    }

    public function unverify(User $user)
    {
        $user->email_verified_at = null;
        $user->save();

        return redirect()->route('admin.users')->with('success', $user->name.' verification has been removed.');
    }

    public function updateRole(Request $request, User $user)
    {
        $request->validate([
            'role' => ['required', Rule::in([User::ROLE_GUEST, User::ROLE_STAFF, User::ROLE_ADMIN])],
        ]);

        if ($user->isSuperAdmin() && $request->input('role') !== User::ROLE_ADMIN) {
            return redirect()->route('admin.users')->with('error', 'The primary super admin account must remain an admin.');
        }

        $role = (string) $request->input('role');
        $user->role = $role;

        if ($role === User::ROLE_GUEST) {
            // No staff access: remove the approval and end any open session.
            $user->role_assigned_at = null;
            $user->role_assigned_by = null;
            $user->save();
            if (! $user->isSuperAdmin() && $user->id !== auth()->id()) {
                $user->forceLogout();
            }

            return redirect()->route('admin.users')->with('success', $user->name.' now has no staff access (website guest only).');
        }

        $user->role_assigned_at = now();
        $user->role_assigned_by = auth()->id();
        $user->save();

        $message = 'Role updated for '.$user->name.'.';
        if ($user->email_verified_at === null) {
            $message .= ' They can sign in after confirming their email (or after you press Verify).';
        }

        return redirect()->route('admin.users')->with('success', $message);
    }

    public function resetPassword(Request $request, User $user)
    {
        $request->validate([
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $user->password = Hash::make($request->input('password'));
        $user->save();

        return redirect()->route('admin.users')->with('success', 'Password updated for '.$user->name.'.');
    }
}
