@extends('layouts.adminbase')

@section('content')
<div id="layoutSidenav">
    <div id="layoutSidenav_nav">
        @include('admin.includes.sidenav')
    </div>
    <div id="layoutSidenav_content">
        <main>
            <div class="container-fluid px-4">
                <ol class="breadcrumb mb-4">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></li>
                    <li class="breadcrumb-item active">Users</li>
                </ol>

                @if (session('success'))
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        {{ session('success') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif
                @if (session('error'))
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        {{ session('error') }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif

                <div class="card mb-4">
                    <div class="card-header">
                        <i class="fas fa-users me-1"></i> User accounts
                    </div>
                    <div class="card-body">
                        <p class="text-muted small mb-3">
                            Verify accounts, assign admin or staff roles, and reset passwords. Only the super admin can access this page.
                        </p>
                        <div class="alert alert-light border small mb-3">
                            <strong>Who can sign in to the admin:</strong> only accounts with a <strong>confirmed email</strong> and a
                            <strong>Staff or Admin role you assigned</strong>. Website sign-ups start as <em>Guest</em>: they can book and
                            unlock the guest discount, but never open the admin.
                        </div>

                        @error('confirm')
                            <div class="alert alert-danger small">{{ $message }}</div>
                        @enderror

                        <div class="d-flex flex-wrap gap-3 align-items-start mb-4">
                            <form method="POST" action="{{ route('admin.users.destroy-unverified') }}" class="border rounded p-3 bg-light"
                                onsubmit="return confirm('Delete {{ $deletableUnverified }} unverified account(s)? This cannot be undone.');">
                                @csrf
                                @method('DELETE')
                                <div class="fw-semibold mb-1"><i class="fas fa-user-slash me-1"></i> Delete all unverified accounts ({{ $deletableUnverified }})</div>
                                <p class="small text-muted mb-2">Removes every account that never confirmed its email. Kept: you, the super admin, and accounts you gave a Staff/Admin role. Their bookings stay in the system.</p>
                                <div class="d-flex gap-2">
                                    <input type="text" name="confirm" class="form-control form-control-sm" style="max-width: 160px;" placeholder="Type DELETE" autocomplete="off" required @disabled($deletableUnverified === 0)>
                                    <button type="submit" class="btn btn-sm btn-danger" @disabled($deletableUnverified === 0)>Delete</button>
                                </div>
                            </form>

                            <form method="POST" action="{{ route('admin.users.logout-all') }}" class="border rounded p-3 bg-light"
                                onsubmit="return confirm('Sign out everyone except you, on every device?');">
                                @csrf
                                <div class="fw-semibold mb-1"><i class="fas fa-sign-out-alt me-1"></i> Sign everyone out</div>
                                <p class="small text-muted mb-2">Ends every open session and “remember me” login except yours. People must sign in again.</p>
                                <button type="submit" class="btn btn-sm btn-dark">Sign everyone out</button>
                            </form>
                        </div>
                        @php
                            $tabs = [
                                'all' => 'All',
                                'admin' => 'Admin & staff access',
                                'pending' => 'Waiting for approval',
                                'discount' => 'Discount guests',
                                'guests' => 'Other website guests',
                            ];
                        @endphp
                        <ul class="nav nav-pills flex-wrap gap-1 mb-3" aria-label="Filter accounts">
                            @foreach ($tabs as $key => $label)
                                <li class="nav-item">
                                    <a class="nav-link py-1 px-3 {{ $show === $key ? 'active' : '' }}" href="{{ route('admin.users', $key === 'all' ? [] : ['show' => $key]) }}">
                                        {{ $label }} <span class="badge {{ $show === $key ? 'bg-light text-dark' : 'bg-secondary' }} ms-1">{{ $counts[$key] }}</span>
                                    </a>
                                </li>
                            @endforeach
                        </ul>

                        <div class="table-responsive">
                            <table class="table table-bordered table-hover align-middle">
                                <thead>
                                    <tr>
                                        <th>Name</th>
                                        <th>Email</th>
                                        <th style="min-width: 160px;">Account type</th>
                                        <th>Verified</th>
                                        <th style="min-width: 230px;">Role</th>
                                        <th style="min-width: 280px;">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($users as $user)
                                        <tr>
                                            <td>{{ $user->name }}</td>
                                            <td>
                                                {{ $user->email }}
                                                <div class="small text-muted">Joined {{ optional($user->created_at)->format('M j, Y') ?? '—' }}</div>
                                            </td>
                                            <td>
                                                @php $type = $user->accountType(); @endphp
                                                <span class="badge {{ $type['badge'] }}">{{ $type['label'] }}</span>
                                                <div class="small text-muted">{{ $type['hint'] }}</div>
                                            </td>
                                            <td>
                                                @if ($user->email_verified_at)
                                                    <span class="badge bg-success">Yes</span>
                                                    <div class="small text-muted">{{ $user->email_verified_at->format('M j, Y') }}</div>
                                                @else
                                                    <span class="badge bg-secondary">No</span>
                                                @endif
                                            </td>
                                            <td>
                                                <form method="POST" action="{{ route('admin.users.role', $user) }}" class="d-flex gap-2 align-items-center">
                                                    @csrf
                                                    @method('PATCH')
                                                    <select name="role" class="form-select form-select-sm" style="min-width: 150px; max-width: 170px;" aria-label="Role for {{ $user->name }}">
                                                        <option value="{{ \App\Models\User::ROLE_GUEST }}" @selected($user->isGuest())>Guest (no admin)</option>
                                                        <option value="{{ \App\Models\User::ROLE_STAFF }}" @selected((string) $user->role === \App\Models\User::ROLE_STAFF)>Staff</option>
                                                        <option value="{{ \App\Models\User::ROLE_ADMIN }}" @selected((string) $user->role === \App\Models\User::ROLE_ADMIN)>Admin</option>
                                                    </select>
                                                    <button type="submit" class="btn btn-sm btn-outline-primary">Save</button>
                                                </form>
                                                @if ($user->hasStaffRole() && ! $user->roleIsApproved())
                                                    <div class="small text-danger mt-1">Not approved — press Save to allow sign-in</div>
                                                @elseif ($user->hasStaffRole() && ! $user->email_verified_at && ! $user->isSuperAdmin())
                                                    <div class="small text-warning mt-1">Can sign in after confirming email</div>
                                                @endif
                                            </td>
                                            <td>
                                                <div class="d-flex flex-wrap gap-2">
                                                    @if ($user->email_verified_at)
                                                        <form method="POST" action="{{ route('admin.users.unverify', $user) }}">
                                                            @csrf
                                                            <button type="submit" class="btn btn-sm btn-outline-secondary">Unverify</button>
                                                        </form>
                                                    @else
                                                        <form method="POST" action="{{ route('admin.users.verify', $user) }}">
                                                            @csrf
                                                            <button type="submit" class="btn btn-sm btn-success">Verify</button>
                                                        </form>
                                                    @endif

                                                    @if (! $user->is(auth()->user()))
                                                        <form method="POST" action="{{ route('admin.users.logout', $user) }}">
                                                            @csrf
                                                            <button type="submit" class="btn btn-sm btn-outline-dark">Sign out</button>
                                                        </form>
                                                    @endif

                                                    <button
                                                        type="button"
                                                        class="btn btn-sm btn-warning"
                                                        data-bs-toggle="collapse"
                                                        data-bs-target="#reset-{{ $user->id }}"
                                                    >Reset password</button>
                                                </div>

                                                <div class="collapse mt-2" id="reset-{{ $user->id }}">
                                                    <form method="POST" action="{{ route('admin.users.reset-password', $user) }}" class="border rounded p-3 bg-light">
                                                        @csrf
                                                        <div class="mb-2">
                                                            <label class="form-label small mb-0">New password</label>
                                                            <input type="password" name="password" class="form-control form-control-sm" required autocomplete="new-password">
                                                        </div>
                                                        <div class="mb-2">
                                                            <label class="form-label small mb-0">Confirm password</label>
                                                            <input type="password" name="password_confirmation" class="form-control form-control-sm" required autocomplete="new-password">
                                                        </div>
                                                        <button type="submit" class="btn btn-sm btn-primary">Update password</button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="6" class="text-center text-muted py-4">No accounts in this group.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
</div>
@endsection
