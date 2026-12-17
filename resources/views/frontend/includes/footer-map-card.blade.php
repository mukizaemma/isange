@php
    $mapEmbed = trim((string) ($setting->google_map_embed ?? ''));
    $mapsLink = trim((string) ($setting->url_google_business ?? ''));
@endphp
<div class="ma-footer-map-card" aria-label="Resort location on map">
    <div class="ma-footer-map-card__embed">
        @if ($mapEmbed !== '')
            {!! $mapEmbed !!}
        @else
            <iframe
                src="https://www.google.com/maps?q={{ urlencode(($setting->company ?? 'Isange Paradise Resort').', Musanze, Rwanda') }}&output=embed"
                title="Isange Paradise location"
                loading="lazy"
                referrerpolicy="no-referrer-when-downgrade"
                allowfullscreen=""
            ></iframe>
        @endif
    </div>
    @if ($mapsLink !== '')
        <a href="{{ $mapsLink }}" class="ma-footer-map-card__link" target="_blank" rel="noopener noreferrer">
            Open in Google Maps <i class="fas fa-external-link-alt" aria-hidden="true"></i>
        </a>
    @endif
</div>
