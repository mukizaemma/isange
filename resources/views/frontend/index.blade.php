@extends('layouts.frontbase')

@section('content')

@php
    use App\Support\PageHeaderResolver;

    $welcomeHeader = ($pageHeaders ?? collect())['about'] ?? null;
    $welcomeImage = PageHeaderResolver::resolve('about', $setting, $about, $welcomeHeader)['imageUrl']
        ?? (! empty($about?->aboutImage)
            ? asset('storage/images/gallery/' . ltrim($about->aboutImage, '/'))
            : null);

    $welcomeParagraphs = [];
    $welcomeHtml = $about->welcome ?? '';
    if ($welcomeHtml !== '') {
        if (preg_match_all('/<p\b[^>]*>.*?<\/p>/is', $welcomeHtml, $welcomeMatches)) {
            $welcomeParagraphs = $welcomeMatches[0];
        } else {
            $plain = trim(preg_replace('/\s+/', ' ', strip_tags($welcomeHtml)));
            if ($plain !== '') {
                foreach (preg_split('/(?:\r\n|\r|\n){2,}/', $welcomeHtml) as $chunk) {
                    $chunk = trim(strip_tags($chunk));
                    if ($chunk !== '') {
                        $welcomeParagraphs[] = '<p>' . e($chunk) . '</p>';
                    }
                }
                if ($welcomeParagraphs === [] && $plain !== '') {
                    $welcomeParagraphs[] = '<p>' . e($plain) . '</p>';
                }
            }
        }
    }
    $welcomePreview = array_slice($welcomeParagraphs, 0, 2);
    $welcomeHasMore = count($welcomeParagraphs) > 2;

    $homeHeroImage = $slides->first()?->imageUrl();
    $home = \App\Support\PageContent::get('home', $pageHeaders ?? collect());
    $hs = $home['sections'];
    $whyCards = array_values(array_filter($hs['why_cards'] ?? [], fn ($c) => trim((string) ($c['title'] ?? '')) !== ''));
    $eventTypes = array_values(array_filter($hs['events_types'] ?? [], fn ($t) => trim((string) $t) !== ''));
    $homeExperiences = array_slice(\App\Support\ExperienceCatalog::items($pageHeaders ?? null), 0, 9);
    $today = now()->toDateString();
@endphp

@if (! empty($homeHeroImage))
    @push('head')
        <link rel="preload" as="image" href="{{ $homeHeroImage }}" fetchpriority="high">
    @endpush
@endif

{{-- 1. HERO (full-width slides — header & caption from admin) --}}
<section class="isange-hero isange-hero--full rel z-1">
    @if ($slides->isNotEmpty())
        <div
            id="isangeHeroCarousel"
            class="carousel slide carousel-fade isange-hero-carousel"
            data-bs-ride="carousel"
            data-bs-interval="5000"
            data-bs-pause="false"
        >
            <div class="carousel-inner">
                @foreach ($slides as $index => $slide)
                    <div class="carousel-item {{ $index === 0 ? 'active' : '' }}">
                        <div class="isange-hero-slide">
                            @if ($slide->imageUrl())
                                <img
                                    src="{{ $slide->imageUrl() }}"
                                    class="isange-hero-slide__img"
                                    alt="{{ $slide->heading ?: 'Isange Paradise Resort' }}"
                                    width="1920"
                                    height="1080"
                                    {!! $index === 0 ? 'fetchpriority="high"' : 'loading="lazy"' !!}
                                >
                            @endif
                            <div class="isange-hero__overlay" aria-hidden="true"></div>
                            <div class="isange-hero__content-wrap">
                                <div class="isange-hero__content">
                                    @if (! empty($slide->heading))
                                        <h1 class="isange-hero__title">{{ $slide->heading }}</h1>
                                    @endif
                                    @if (! empty($slide->subheading))
                                        <p class="isange-hero__caption">{{ $slide->subheading }}</p>
                                    @endif
                                    <div class="isange-hero__actions">
                                        <a href="#reserve" class="theme-btn">Book Your Stay <i class="far fa-angle-right"></i></a>
                                        <a href="https://www.future4kids.at/" class="theme-btn style-three" target="_blank" rel="noopener noreferrer">Future 4 Kids <i class="fas fa-external-link-alt"></i></a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
            @if ($slides->count() > 1)
                <button
                    class="carousel-control-prev isange-hero-carousel__control"
                    type="button"
                    data-bs-target="#isangeHeroCarousel"
                    data-bs-slide="prev"
                >
                    <span class="isange-hero-carousel__arrow" aria-hidden="true"><i class="fas fa-angle-left"></i></span>
                    <span class="visually-hidden">Previous slide</span>
                </button>
                <button
                    class="carousel-control-next isange-hero-carousel__control"
                    type="button"
                    data-bs-target="#isangeHeroCarousel"
                    data-bs-slide="next"
                >
                    <span class="isange-hero-carousel__arrow" aria-hidden="true"><i class="fas fa-angle-right"></i></span>
                    <span class="visually-hidden">Next slide</span>
                </button>
            @endif
        </div>
    @else
        <div class="isange-hero-slide isange-hero-slide--fallback">
            <div class="isange-hero__overlay" aria-hidden="true"></div>
            <div class="isange-hero__content-wrap">
                <div class="isange-hero__content">
                    <h1 class="isange-hero__title">Isange Paradise Eco Resort</h1>
                    <p class="isange-hero__caption">Add slides in the admin panel to customize this hero.</p>
                    <div class="isange-hero__actions">
                        <a href="{{ route('room.booking') }}" class="theme-btn">Book Your Stay <i class="far fa-angle-right"></i></a>
                        <a href="https://www.future4kids.at/" class="theme-btn style-three" target="_blank" rel="noopener noreferrer">Future 4 Kids <i class="fas fa-external-link-alt"></i></a>
                    </div>
                </div>
            </div>
        </div>
    @endif
</section>

{{-- 1b. BOOKING BAR — dates carry over to the booking page --}}
<section class="isange-booking-bar rel z-2" aria-labelledby="booking-bar-title">
    <div class="container">
        <form class="isange-booking-bar__card wow fadeInUp delay-0-1s" method="get" action="{{ route('booking.checkout') }}">
            <h2 class="isange-booking-bar__title" id="booking-bar-title">{{ $hs['booking_bar_title'] ?? 'Check dates & book direct' }}</h2>
            <div class="isange-booking-bar__fields">
                <label class="isange-field">
                    <span class="isange-field__label">Check-in</span>
                    <input type="date" name="check_in" min="{{ $today }}" required class="isange-field__input js-date-in">
                </label>
                <label class="isange-field">
                    <span class="isange-field__label">Check-out</span>
                    <input type="date" name="check_out" min="{{ $today }}" required class="isange-field__input js-date-out">
                </label>
                <label class="isange-field isange-field--narrow">
                    <span class="isange-field__label">Adults</span>
                    <input type="number" name="adults" min="1" max="20" value="2" required class="isange-field__input">
                </label>
                <label class="isange-field isange-field--narrow">
                    <span class="isange-field__label">Children</span>
                    <input type="number" name="children" min="0" max="20" value="0" class="isange-field__input">
                </label>
                <button type="submit" class="theme-btn isange-booking-bar__submit">Check availability <i class="far fa-angle-right" aria-hidden="true"></i></button>
            </div>
        </form>
    </div>
</section>

{{-- 1c. HIGHLIGHTS --}}
@include('frontend.includes.highlights-strip')

{{-- 2. ABOUT --}}
<section class="isange-section isange-section--cream rel z-1">
    <div class="container">
        <div class="{{ $welcomeImage ? 'isange-about-split' : 'row' }}">
            @if ($welcomeImage)
                @include('frontend.includes.about-media', [
                    'src' => $welcomeImage,
                    'alt' => 'Isange Paradise Eco Resort in Musanze',
                    'class' => 'wow fadeInLeft delay-0-2s',
                ])
            @endif
            <div class="{{ $welcomeImage ? 'isange-about-copy' : 'col-12' }} wow fadeInUp delay-0-2s">
                <span class="isange-section__eyebrow">{{ $hs['about_eyebrow'] ?? 'About us' }}</span>
                <h2>{{ $hs['about_title'] ?? 'Welcome to Isange Paradise' }}</h2>
                @if (count($welcomePreview) > 0)
                    <div class="welcome-prose isange-about-excerpt mb-3">
                        @foreach ($welcomePreview as $paragraph)
                            {!! $paragraph !!}
                        @endforeach
                    </div>
                    @if ($welcomeHasMore)
                        <a href="{{ route('aboutUs') }}" class="theme-btn style-three">View more <i class="far fa-angle-right"></i></a>
                    @endif
                @else
                    <p class="text-muted mb-3">Add your welcome text in the admin About section.</p>
                    <a href="{{ route('aboutUs') }}" class="theme-btn style-three">About us <i class="far fa-angle-right"></i></a>
                @endif
            </div>
        </div>
    </div>
</section>

{{-- 3. ACCOMMODATION --}}
<section class="room-area-three rooms-on-white isange-section rel z-1 bgc-white">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-xl-8 col-lg-10 text-center mb-50 wow fadeInUp delay-0-2s">
                <span class="isange-section__eyebrow">{{ $hs['accommodation_eyebrow'] ?? 'Accommodation' }}</span>
                <h2>{{ $hs['accommodation_title'] ?? 'Stay in Comfort, Surrounded by Nature' }}</h2>
                <p class="mb-0">{{ $hs['accommodation_intro'] ?? 'Each room is thoughtfully designed to offer comfort, privacy, and beautiful garden views.' }}</p>
            </div>
        </div>
        <div class="row g-4 justify-content-center">
            @forelse ($rooms->take(6) as $room)
                <div class="col-md-6 col-lg-4 wow fadeInUp delay-0-2s">
                    <article class="room-two-item home-room-card h-100 d-flex flex-column">
                        <div class="image home-room-card__image">
                            <a href="{{ route('singleRoom', ['slug' => $room->slug]) }}" class="d-block h-100" tabindex="-1" aria-hidden="true">
                                <img class="home-room-card__img" src="{{ asset('storage/images/rooms/' . $room->image) }}" alt="" loading="lazy" width="800" height="500">
                            </a>
                        </div>
                        <div class="content flex-grow-1 d-flex flex-column">
                            <h3 class="home-room-card__title mb-2">
                                <a href="{{ route('singleRoom', ['slug' => $room->slug]) }}">{{ $room->roomName }}</a>
                            </h3>
                            @include('frontend.includes.room-price', ['room' => $room])
                            @if ($room->maxGuests())
                                <p class="home-room-card__sleeps"><i class="fas fa-user-friends" aria-hidden="true"></i> Sleeps up to {{ $room->maxGuests() }} {{ \Illuminate\Support\Str::plural('guest', $room->maxGuests()) }}</p>
                            @endif
                            @if (! empty(trim(strip_tags($room->description ?? ''))))
                                <p class="home-room-card__desc text-muted mb-3 flex-grow-1">{!! \Illuminate\Support\Str::limit(strip_tags($room->description), 120) !!}</p>
                            @else
                                <div class="flex-grow-1"></div>
                            @endif
                            <div class="home-room-card__actions mt-auto">
                                <button type="button"
                                    class="theme-btn home-room-card__btn home-room-card__btn--book"
                                    data-add-room
                                    data-room-id="{{ $room->id }}"
                                    data-room-slug="{{ $room->slug }}"
                                    data-room-name="{{ $room->roomName }}"
                                    data-room-price="{{ $room->guestVisiblePriceUsd((bool) auth()->user()?->hasUnlockedDiscount()) }}"
                                    data-room-list-price="{{ $room->listPriceUsd() }}"
                                    data-room-discount-applied="{{ $room->guestSeesDiscount((bool) auth()->user()?->hasUnlockedDiscount()) ? '1' : '0' }}"
                                    data-room-image="{{ asset('storage/images/rooms/' . $room->image) }}">
                                    <span data-add-room-label>Book Now</span>
                                </button>
                                <a href="{{ route('singleRoom', ['slug' => $room->slug]) }}" class="home-room-card__details">
                                    View details <i class="far fa-angle-right" aria-hidden="true"></i>
                                </a>
                            </div>
                        </div>
                    </article>
                </div>
            @empty
                <div class="col-12 text-center text-muted py-4">
                    <p>Accommodation listings coming soon. <a href="{{ route('contact') }}">Contact us</a> to book.</p>
                </div>
            @endforelse
        </div>
        <div class="isange-cta-row text-center mt-50 wow fadeInUp delay-0-2s">
            <a href="#reserve" class="theme-btn">Request your stay <i class="far fa-angle-right"></i></a>
            <a href="{{ route('rooms') }}" class="theme-btn style-three">View all rooms <i class="far fa-angle-right"></i></a>
        </div>
        <div class="text-center mt-40 wow fadeInUp">
            <p class="small text-muted mb-0">{{ $hs['accommodation_footnote'] ?? 'Amenities include private bathroom, hot shower, balcony or terrace, garden access, and comfortable bedding.' }}</p>
        </div>
    </div>
</section>

{{-- 4. WHY STAY --}}
<section class="isange-section isange-section--cream rel z-1">
    <div class="container">
        <div class="row justify-content-center mb-50">
            <div class="col-lg-8 text-center wow fadeInUp delay-0-2s">
                <span class="isange-section__eyebrow">{{ $hs['why_eyebrow'] ?? 'Why stay with us' }}</span>
                <h2>{{ $hs['why_title'] ?? 'Why Guests Love Isange Paradise' }}</h2>
                @if (! empty($hs['why_intro']))
                    <p class="isange-section__lead mb-0">{{ $hs['why_intro'] }}</p>
                @endif
            </div>
        </div>
        <div class="row g-4">
            @foreach ($whyCards as $i => $card)
            <div class="col-sm-6 col-lg-3 wow fadeInUp delay-0-{{ min(1 + $i % 4, 5) }}s">
                <div class="isange-why-card h-100">
                    <div class="isange-why-card__icon"><i class="fas {{ $card['icon'] ?? 'fa-star' }}" aria-hidden="true"></i></div>
                    <h3>{{ $card['title'] ?? '' }}</h3>
                    <p class="mb-0">{{ $card['text'] ?? '' }}</p>
                </div>
            </div>
            @endforeach
        </div>
        <div class="isange-cta-row text-center mt-50 wow fadeInUp delay-0-2s">
            <a href="#reserve" class="theme-btn">Book direct <i class="far fa-angle-right"></i></a>
        </div>
    </div>
</section>

{{-- 5. EXPERIENCES --}}
<section class="isange-section rel z-1 bgc-white">
    <div class="container">
        <div class="row g-4 align-items-start">
            <div class="col-lg-5 wow fadeInUp delay-0-2s">
                <span class="isange-section__eyebrow">{{ $hs['experiences_eyebrow'] ?? 'Experiences' }}</span>
                <h2>{{ $hs['experiences_title'] ?? 'Explore Northern Rwanda' }}</h2>
                <p>{{ $hs['experiences_intro'] ?? 'From iconic gorilla trekking to cultural village visits — we can help arrange your full adventure itinerary.' }}</p>
                <a href="{{ route('experiences') }}" class="theme-btn mt-3">All experiences <i class="far fa-angle-right"></i></a>
            </div>
            <div class="col-lg-7 wow fadeInUp delay-0-3s">
                <ul class="isange-experience-list isange-experience-list--cart">

                    @foreach ($homeExperiences as $hex)
                    @php $hex += ['icon' => 'fa-star', 'title' => '']; @endphp
                    <li class="isange-experience-list__row">
                        <a href="{{ route('experiences') }}#{{ $hex['id'] }}"><i class="fas {{ $hex['icon'] }}" aria-hidden="true"></i> {{ $hex['title'] }}</a>
                        <button type="button" class="isange-experience-list__add" title="Add to itinerary"
                            data-add-experience="{{ $hex['id'] }}"
                            data-exp-title="{{ $hex['title'] }}"
                            data-exp-icon="{{ $hex['icon'] }}"
                            aria-label="Add {{ $hex['title'] }} to cart">+</button>
                    </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>
</section>

{{-- 6. RESTAURANT --}}
@include('frontend.includes.home-dining-choose-row')

{{-- 7. EVENTS & GARDEN --}}
<section class="isange-section isange-section--green isange-events-section rel z-1">
    <div class="container">
        <div class="row justify-content-center text-center mb-40 wow fadeInUp">
            <div class="col-lg-8">
                <span class="isange-section__eyebrow">{{ $hs['events_eyebrow'] ?? 'Events & garden' }}</span>
                <h2>{{ $hs['events_title'] ?? 'Celebrate in Nature' }}</h2>
                <p class="mb-0">{{ $hs['events_intro'] ?? '' }}</p>
                @if (! empty($hs['events_capacity']))
                <span class="isange-events-capacity">{{ $hs['events_capacity'] }}</span>
                @endif
            </div>
        </div>
        <div class="row g-3 justify-content-center">
            @foreach ($eventTypes as $eventType)
            <div class="col-6 col-md-4 col-lg wow fadeInUp delay-0-2s">
                <div class="isange-why-card isange-why-card--on-green py-4">
                    <h3 class="h5 mb-0">{{ $eventType }}</h3>
                </div>
            </div>
            @endforeach
        </div>
        <div class="text-center mt-40">
            <a href="{{ route('contact') }}" class="theme-btn">Plan your event <i class="far fa-angle-right"></i></a>
            <a href="{{ route('facilities') }}#garden" class="theme-btn style-three ms-sm-2 mt-2 mt-sm-0">Explore our gardens <i class="far fa-angle-right"></i></a>
        </div>
    </div>
</section>

{{-- 8. RESERVE — short booking request; only sends with a valid email --}}
@include('frontend.includes.reserve-section', ['from' => 'home', 'bookingRooms' => $rooms])

@include('frontend.includes.youtube-stories-widget', ['variant' => 'white'])

@if (! empty($latestBlogs) && $latestBlogs->isNotEmpty())
{{-- Latest news & updates --}}
<section class="isange-updates isange-section isange-section--cream rel z-1">
    <div class="container">
        <div class="row justify-content-center mb-50">
            <div class="col-lg-8 text-center wow fadeInUp delay-0-2s">
                <span class="isange-section__eyebrow">News &amp; updates</span>
                <h2>Stories from Isange Paradise</h2>
                <p class="mb-0">Announcements, travel tips, and news from the resort and our community.</p>
            </div>
        </div>
        <div class="row g-4">
            @include('frontend.includes.blog-update-cards', ['blogs' => $latestBlogs])
        </div>
        <div class="text-center mt-50 wow fadeInUp delay-0-2s">
            <a href="{{ route('blogs') }}" class="theme-btn style-three">All updates <i class="far fa-angle-right"></i></a>
        </div>
    </div>
</section>
@endif

{{-- 9. FINAL CTA --}}
@include('frontend.includes.book-direct-cta', ['bookHref' => '#reserve'])

@endsection
