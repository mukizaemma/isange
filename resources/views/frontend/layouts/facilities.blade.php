<section class="facility-grid-section isange-section">
    <div class="container">
        @php $facilitiesSections = \App\Support\PageContent::get('facilities', $pageHeaders ?? collect())['sections']; @endphp
        <div class="section-title text-center mb-5">
            <h2>{{ $facilitiesSections['grid_title'] ?? 'Our Facilities' }}</h2>
            @if (! empty($facilitiesSections['grid_intro']))
                <p class="isange-section__lead mb-0">{{ $facilitiesSections['grid_intro'] }}</p>
            @endif
        </div>
        <div class="row g-4 align-items-stretch">
            @foreach ($facilities as $rs)
                @php
                    $facilityPlain = trim(preg_replace(
                        '/\s+/u',
                        ' ',
                        html_entity_decode(preg_replace('/<[^>]+>/', ' ', (string) ($rs->description ?? '')), ENT_QUOTES | ENT_HTML5, 'UTF-8')
                    ));
                    $facilityExcerpt = $facilityPlain !== ''
                        ? \Illuminate\Support\Str::words($facilityPlain, 32, '…')
                        : '';
                @endphp
                <div class="col-lg-4 col-md-6 d-flex">
                    <article class="facility-card" @if (! empty($rs->slug)) id="{{ $rs->slug }}" @endif>
                        <a class="facility-card__media" href="{{ route('facilitySingle', ['slug' => $rs->slug]) }}">
                            @if (! empty($rs->image))
                                <img src="{{ asset('storage/images/facilities/'.$rs->image) }}" alt="{{ $rs->title }}" loading="lazy">
                            @endif
                        </a>
                        <div class="facility-card__body">
                            <h3 class="facility-card__title">
                                <a href="{{ route('facilitySingle', ['slug' => $rs->slug]) }}">{{ $rs->title }}</a>
                            </h3>
                            @if ($facilityExcerpt !== '')
                                <p class="facility-card__excerpt">{{ $facilityExcerpt }}</p>
                            @else
                                <p class="facility-card__excerpt"></p>
                            @endif
                            <a href="{{ route('facilitySingle', ['slug' => $rs->slug]) }}" class="facility-card__more">Learn more</a>
                        </div>
                    </article>
                </div>
            @endforeach
        </div>
    </div>
</section>
