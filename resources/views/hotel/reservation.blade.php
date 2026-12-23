@php
    use App\Models\GuestBookingRequest;
    $hotelName = ($setting->company ?? '') ?: 'Isange Paradise Resort';
    $hasGuestEmail = (bool) filter_var(trim((string) $booking->guest_email), FILTER_VALIDATE_EMAIL);
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="referrer" content="no-referrer">
    <title>Reservation {{ $booking->public_id }} — {{ $hotelName }}</title>
    <link rel="stylesheet" href="{{ asset('assets/css/bootstrap.min.css') }}">
    <style>
        body { background: #f4f6f3; color: #1f2a24; }
        .hotel-res { max-width: 760px; margin: 0 auto; padding: 24px 16px 48px; }
        .hotel-res__brand { display: flex; align-items: center; gap: 12px; margin-bottom: 20px; }
        .hotel-res__brand img { height: 48px; width: auto; }
        .hotel-res__card { background: #fff; border: 1px solid #dfe5df; border-radius: 12px; padding: 24px; margin-bottom: 20px; }
        .hotel-res__facts { display: grid; grid-template-columns: max-content 1fr; gap: 6px 18px; margin: 0; }
        .hotel-res__facts dt { font-weight: 600; color: #56635b; }
        .hotel-res__facts dd { margin: 0; overflow-wrap: anywhere; }
        .hotel-res .btn-primary { background: #106b38; border-color: #106b38; }
        .hotel-res .btn-primary:hover, .hotel-res .btn-primary:focus { background: #0b5129; border-color: #0b5129; }
        @media (max-width: 480px) { .hotel-res__facts { grid-template-columns: 1fr; } .hotel-res__facts dd { margin-bottom: 8px; } }
    </style>
</head>
<body>
<main class="hotel-res">
    <div class="hotel-res__brand">
        <img src="{{ ! empty($setting->logo ?? null) ? asset('storage/images/'.ltrim($setting->logo, '/')) : asset('assets/images/isange-logo.png') }}" alt="{{ $hotelName }}">
        <span class="text-muted small">Hotel team · reservation review</span>
    </div>

    @foreach (['success' => 'success', 'warning' => 'warning', 'error' => 'danger'] as $key => $class)
        @if (session($key))
            <div class="alert alert-{{ $class }}" role="status">{{ session($key) }}</div>
        @endif
    @endforeach
    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <section class="hotel-res__card">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <h1 class="h4 mb-0">Reservation #{{ $booking->public_id }}</h1>
            <span class="badge {{ GuestBookingRequest::statusBadgeClass($booking->status) }}">{{ GuestBookingRequest::statusLabel($booking->status) }}</span>
        </div>
        <dl class="hotel-res__facts">
            <dt>Guest</dt><dd>{{ $booking->guest_name ?: '—' }}</dd>
            <dt>Email</dt><dd>@if ($hasGuestEmail)<a href="mailto:{{ $booking->guest_email }}">{{ $booking->guest_email }}</a>@else — @endif</dd>
            <dt>Phone</dt><dd>@if ($booking->guest_phone)<a href="tel:{{ preg_replace('/[^\d+]/', '', $booking->guest_phone) }}">{{ $booking->guest_phone }}</a>@else — @endif</dd>
            @if ($booking->guest_country)<dt>Country</dt><dd>{{ $booking->guest_country }}</dd>@endif
            <dt>Stay</dt><dd>{{ $booking->check_in?->format('D, M j, Y') }} – {{ $booking->check_out?->format('D, M j, Y') }} ({{ $booking->nightsCount() }} {{ \Illuminate\Support\Str::plural('night', $booking->nightsCount()) }})</dd>
            <dt>Guests</dt><dd>{{ $booking->stayGuestsLabel() }}</dd>
            <dt>Room</dt><dd>{{ $booking->roomSummary() }}</dd>
            <dt>Estimated total</dt><dd>{{ $booking->formattedTotalUsd() }}</dd>
            <dt>Payment</dt><dd>{{ GuestBookingRequest::paymentLabel($booking->payment_method) }}</dd>
            @if ($booking->airport_pickup || $booking->airport_dropoff)
                <dt>Airport</dt><dd>{{ collect([$booking->airport_pickup ? 'Pickup' : null, $booking->airport_dropoff ? 'Drop-off' : null])->filter()->join(' and ') }}</dd>
            @endif
            <dt>Special requests</dt><dd>{{ $booking->additional_requests ?: '—' }}</dd>
            <dt>Received</dt><dd>{{ $booking->created_at?->format('M j, Y H:i') }}</dd>
            @if ($booking->reviewed_at)<dt>Last reviewed</dt><dd>{{ $booking->reviewed_at->format('M j, Y H:i') }}</dd>@endif
            @if ($booking->admin_message)<dt>Last message to guest</dt><dd>{{ $booking->admin_message }}</dd>@endif
        </dl>
    </section>

    <section class="hotel-res__card">
        <h2 class="h5">Update status</h2>
        @if ($statusChoices !== [])
            <form method="POST" action="{{ $statusUrl }}">
                @csrf
                <fieldset class="mb-3">
                    <legend class="form-label fs-6">New status</legend>
                    @foreach ($statusChoices as $value => $label)
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="status" id="status_{{ $value }}" value="{{ $value }}" required
                                @checked(old('status', $booking->isPending() ? GuestBookingRequest::STATUS_CONFIRMED : null) === $value)>
                            <label class="form-check-label" for="status_{{ $value }}">{{ $label }}</label>
                        </div>
                    @endforeach
                </fieldset>
                <div class="mb-3">
                    <label for="admin_message" class="form-label">Message to the guest <span class="text-muted fw-normal">(optional)</span></label>
                    <textarea name="admin_message" id="admin_message" rows="4" class="form-control" maxlength="5000" placeholder="Included in the email the guest receives with this update.">{{ old('admin_message') }}</textarea>
                </div>
                <div class="form-check mb-3">
                    <input type="hidden" name="notify_guest" value="0">
                    <input class="form-check-input" type="checkbox" value="1" id="notify_guest" name="notify_guest" @checked(old('notify_guest', true)) @disabled(! $hasGuestEmail)>
                    <label class="form-check-label" for="notify_guest">
                        {{ $hasGuestEmail ? 'Email the guest about this update' : 'No guest email on file — contact the guest by phone or WhatsApp' }}
                    </label>
                </div>
                <button type="submit" class="btn btn-primary">Save status</button>
            </form>
        @else
            <p class="text-muted mb-0">This reservation is {{ strtolower(GuestBookingRequest::statusLabel($booking->status)) }} and its status can no longer be changed from this link.</p>
        @endif
    </section>

    <section class="hotel-res__card">
        <h2 class="h5">Send the guest a message</h2>
        @if ($hasGuestEmail)
            <p class="text-muted small">Ask a question or share details without changing the status. The guest can reply straight to the hotel email.</p>
            <form method="POST" action="{{ $messageUrl }}">
                @csrf
                <label for="message" class="form-label visually-hidden">Message</label>
                <textarea name="message" id="message" rows="4" class="form-control mb-3" maxlength="5000" required placeholder="For example: What time do you expect to arrive?">{{ old('message') }}</textarea>
                <button type="submit" class="btn btn-outline-secondary">Send message</button>
            </form>
        @else
            <p class="text-muted mb-0">This reservation has no guest email. Contact the guest by phone or WhatsApp.</p>
        @endif
    </section>

    <p class="small text-muted">This page opened from the hotel's booking email. Anyone with the link can act on this reservation, so keep that email within the hotel team.</p>
</main>
</body>
</html>
