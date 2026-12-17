{{--
    Closing "book direct" band shared by the home and inner pages.
    Title/text and review texts: Website content → Home (CTA, Reviews). Review links: Settings.
    Params: bookHref (default: the booking page).
--}}
@php
    $hs = \App\Support\PageContent::get('home', $pageHeaders ?? collect())['sections'];
    $bookHref = $bookHref ?? route('booking.checkout');
    $reviewLinks = array_filter([
        'TripAdvisor' => trim((string) ($setting->url_tripadvisor ?? '')),
        'Google' => trim((string) ($setting->url_google_business ?? '')),
    ]);
@endphp
<section class="isange-cta-band rel z-1 wow fadeInUp">
    <div class="container">
        <h2>{{ $hs['cta_title'] ?? 'Book Your Eco Stay' }}</h2>
        <p>{{ $hs['cta_text'] ?? '' }}</p>
        <div class="isange-cta-row">
            <a href="{{ $bookHref }}" class="theme-btn">Book Your Stay <i class="far fa-angle-right"></i></a>
            <a href="{{ route('contact') }}" class="theme-btn style-three">Contact us <i class="far fa-angle-right"></i></a>
        </div>
        @if ($reviewLinks !== [])
            <div class="isange-cta-band__reviews">
                <p class="mb-2"><strong>{{ $hs['reviews_title'] ?? 'Read what our guests say' }}</strong> — {{ $hs['reviews_text'] ?? '' }}</p>
                @foreach ($reviewLinks as $label => $url)
                    <a href="{{ $url }}" target="_blank" rel="noopener noreferrer" class="isange-cta-band__review-link"><i class="fab fa-{{ $label === 'Google' ? 'google' : 'tripadvisor' }}" aria-hidden="true"></i> {{ $label }} reviews</a>
                @endforeach
            </div>
        @endif
    </div>
</section>
