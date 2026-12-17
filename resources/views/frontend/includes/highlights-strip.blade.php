{{-- "At a glance" figures — edit in Website content → Home → Highlights. --}}
@php
    $highlights = array_values(array_filter(
        \App\Support\PageContent::get('home', $pageHeaders ?? collect())['sections']['highlights'] ?? [],
        fn ($h) => trim((string) ($h['value'] ?? '')) !== ''
    ));
@endphp
@if ($highlights !== [])
<section class="isange-highlights rel z-1" aria-label="Isange Paradise at a glance">
    <div class="container">
        <ul class="isange-highlights__list">
            @foreach ($highlights as $i => $highlight)
                <li class="isange-highlights__item wow fadeInUp delay-0-{{ min(1 + $i, 5) }}s">
                    <span class="isange-highlights__value">{{ $highlight['value'] }}</span>
                    <span class="isange-highlights__label">{{ $highlight['label'] ?? '' }}</span>
                </li>
            @endforeach
        </ul>
    </div>
</section>
@endif
