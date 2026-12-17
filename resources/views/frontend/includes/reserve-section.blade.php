{{--
    Booking request section (copy + form). The form posts to the checkout and
    only sends with a valid email; the server checks again.
    Params: from (form id for errors), bookingRooms (optional), selectedRoom (optional),
    sectionId, eyebrow/title/intro (optional — default to Website content → Home).
--}}
@php
    $from = $from ?? 'page';
    $sectionId = $sectionId ?? 'reserve';
    $idp = 'qb-'.$from.'-';
    $hs = \App\Support\PageContent::get('home', $pageHeaders ?? collect())['sections'];
    $bookingRooms = $bookingRooms ?? \App\Models\Room::query()->oldest()->get([
        'id', 'roomName', 'slug', 'price', 'price_rwf', 'discount_enabled', 'discount_type', 'discount_value', 'max_guests',
    ]);
    $selectedRoomId = isset($selectedRoom) ? $selectedRoom->id : null;
    $bookingBenefits = array_values(array_filter(
        \App\Support\PageContent::get('booking', $pageHeaders ?? collect())['sections']['benefits_lines'] ?? [],
        fn ($line) => trim((string) ($line['text'] ?? '')) !== ''
    ));
    $today = now()->toDateString();
    $quickForm = old('_from') === $from;
@endphp
<section class="isange-reserve isange-section rel z-1" id="{{ $sectionId }}" aria-labelledby="{{ $sectionId }}-title">
    <div class="container">
        <div class="row g-4 g-xl-5 align-items-start">
            <div class="col-lg-5 wow fadeInLeft delay-0-2s">
                <span class="isange-section__eyebrow">{{ $eyebrow ?? ($hs['reserve_eyebrow'] ?? 'Reserve direct') }}</span>
                <h2 id="{{ $sectionId }}-title">{{ $title ?? ($hs['reserve_title'] ?? 'Request Your Stay') }}</h2>
                <p class="isange-section__lead">{{ $intro ?? ($hs['reserve_intro'] ?? '') }}</p>
                @if ($bookingBenefits !== [])
                    <ul class="isange-reserve__benefits">
                        @foreach ($bookingBenefits as $line)
                            @if (($line['type'] ?? 'bullet') === 'note')
                                <li class="isange-reserve__note">{{ $line['text'] }}</li>
                            @else
                                <li><i class="fas fa-check" aria-hidden="true"></i> {{ $line['text'] }}</li>
                            @endif
                        @endforeach
                    </ul>
                @endif
                <div class="isange-reserve__contact">
                    @if (! empty($setting->phone))
                        <a href="tel:{{ preg_replace('/\s+/', '', $setting->phone) }}"><i class="fas fa-phone-alt" aria-hidden="true"></i> {{ $setting->phone }}</a>
                    @endif
                    @if (! empty($setting->email))
                        <a href="mailto:{{ $setting->email }}"><i class="fas fa-envelope" aria-hidden="true"></i> {{ $setting->email }}</a>
                    @endif
                </div>
            </div>
            <div class="col-lg-7 wow fadeInUp delay-0-3s">
                <form class="isange-reserve__card js-quick-booking" method="post" action="{{ route('booking.checkout.store') }}" novalidate>
                    @csrf
                    <input type="hidden" name="_from" value="{{ $from }}">
                    <input type="hidden" name="payment_method" value="pay_at_hotel">
                    <input type="hidden" name="pay_at_hotel_channel" value="email">

                    @if ($quickForm && $errors->any())
                        <div class="alert alert-danger" role="alert">
                            <strong>Please check your request:</strong>
                            <ul class="mb-0 mt-1 ps-3">
                                @foreach ($errors->all() as $err)
                                    <li>{{ $err }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label" for="{{ $idp }}room">Room <span class="text-danger">*</span></label>
                            <select class="form-select js-native-select" id="{{ $idp }}room" name="room_id" required>
                                <option value="">Choose a room</option>
                                @foreach ($bookingRooms as $room)
                                    <option value="{{ $room->id }}" data-max-guests="{{ $room->maxGuests() }}" @selected((string) ($quickForm ? old('room_id') : $selectedRoomId) === (string) $room->id)>
                                        {{ $room->roomName }}@if ($room->listPriceUsd() !== null) — from ${{ number_format($room->guestVisiblePriceUsd((bool) auth()->user()?->hasUnlockedDiscount()), 0) }} / night @endif @if ($room->maxGuests()) · sleeps {{ $room->maxGuests() }} @endif
                                    </option>
                                @endforeach
                            </select>
                            <div class="invalid-feedback">Please choose a room.</div>
                        </div>
                        <div class="col-6 col-md-3">
                            <label class="form-label" for="{{ $idp }}check_in">Check-in <span class="text-danger">*</span></label>
                            <input type="date" class="form-control js-date-in" id="{{ $idp }}check_in" name="check_in" min="{{ $today }}" value="{{ $quickForm ? old('check_in') : '' }}" required>
                            <div class="invalid-feedback">Choose a check-in date.</div>
                        </div>
                        <div class="col-6 col-md-3">
                            <label class="form-label" for="{{ $idp }}check_out">Check-out <span class="text-danger">*</span></label>
                            <input type="date" class="form-control js-date-out" id="{{ $idp }}check_out" name="check_out" min="{{ $today }}" value="{{ $quickForm ? old('check_out') : '' }}" required>
                            <div class="invalid-feedback">Check-out must be after check-in.</div>
                        </div>
                        <div class="col-6 col-md-3">
                            <label class="form-label" for="{{ $idp }}adults">Adults <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" id="{{ $idp }}adults" name="adults" min="1" max="20" value="{{ $quickForm ? old('adults', 2) : 2 }}" required>
                        </div>
                        <div class="col-6 col-md-3">
                            <label class="form-label" for="{{ $idp }}children">Children</label>
                            <input type="number" class="form-control" id="{{ $idp }}children" name="children" min="0" max="20" value="{{ $quickForm ? old('children', 0) : 0 }}">
                        </div>
                        <div class="col-12 d-none" data-qb-capacity>
                            <div class="alert alert-warning py-2 mb-0" role="status"></div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="{{ $idp }}first">First name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="{{ $idp }}first" name="guest_first_name" maxlength="120" autocomplete="given-name" value="{{ $quickForm ? old('guest_first_name') : '' }}" required>
                            <div class="invalid-feedback">Please enter your first name.</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="{{ $idp }}last">Last name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="{{ $idp }}last" name="guest_last_name" maxlength="120" autocomplete="family-name" value="{{ $quickForm ? old('guest_last_name') : '' }}" required>
                            <div class="invalid-feedback">Please enter your last name.</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="{{ $idp }}email">Email <span class="text-danger">*</span></label>
                            <input type="email" class="form-control js-strict-email @if ($quickForm && $errors->has('guest_email')) is-invalid @endif" id="{{ $idp }}email" name="guest_email" maxlength="255" autocomplete="email" inputmode="email" value="{{ $quickForm ? old('guest_email') : '' }}" required>
                            <div class="invalid-feedback">{{ $quickForm && $errors->has('guest_email') ? $errors->first('guest_email') : 'Enter a valid email address, like name@example.com.' }}</div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="{{ $idp }}phone">Phone / WhatsApp</label>
                            <input type="tel" class="form-control" id="{{ $idp }}phone" name="guest_phone" maxlength="64" autocomplete="tel" value="{{ $quickForm ? old('guest_phone') : '' }}">
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="{{ $idp }}requests">Special requests</label>
                            <textarea class="form-control" id="{{ $idp }}requests" name="additional_requests" rows="2" maxlength="5000" placeholder="Arrival time, gorilla trekking help, dietary needs…">{{ $quickForm ? old('additional_requests') : '' }}</textarea>
                        </div>
                        <div class="col-12">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" value="1" id="{{ $idp }}terms" name="terms_accepted" @checked($quickForm && old('terms_accepted')) required>
                                <label class="form-check-label" for="{{ $idp }}terms">I accept the <a href="{{ route('terms') }}" target="_blank" rel="noopener">hotel policy and terms</a>.</label>
                                <div class="invalid-feedback">Please accept the hotel policy and terms.</div>
                            </div>
                        </div>
                    </div>

                    <x-human-form-fields class="mt-3" />

                    <button type="submit" class="theme-btn isange-reserve__submit w-100 mt-3">Send booking request <i class="far fa-paper-plane" aria-hidden="true"></i></button>
                    @if (! empty($hs['reserve_note']))
                        <p class="isange-reserve__fine text-center mb-0 mt-2">{{ $hs['reserve_note'] }}</p>
                    @endif
                    <p class="isange-reserve__fine text-center mb-0 mt-1">Booking several rooms or adding experiences? <a href="{{ route('booking.checkout') }}">Use the full booking page</a>.</p>
                </form>
            </div>
        </div>
    </div>
</section>

@if ($quickForm && $errors->any())
    @push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            var el = document.getElementById(@json($sectionId));
            if (el) el.scrollIntoView({ block: 'start' });
        });
    </script>
    @endpush
@endif
