@extends('layouts.frontbase')

@section('content')

    @php $cs = \App\Support\PageContent::get('contact', $pageHeaders ?? collect())['sections']; @endphp

    @include('frontend.includes.page-header', ['pageKey' => 'contact'])

        <section id="airport-transfer" class="contact-page-area py-100 rpy-80 rel z-1" tabindex="-1">
            <div class="container">
                <div class="row g-4 justify-content-center mb-55 wow fadeInUp delay-0-2s">
                    <div class="col-md-4">
                        <div class="contact-info-item justify-content-center flex-column text-center border rounded-3 py-4 px-3 h-100 bg-white shadow-sm">
                            <div class="icon mx-auto mb-15">
                                <i class="flaticon-location-1"></i>
                            </div>
                            <div class="content">
                                <span class="title d-block mb-1">Our location</span>
                                <span class="text">{{ $setting->address }}</span>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="contact-info-item justify-content-center flex-column text-center border rounded-3 py-4 px-3 h-100 bg-white shadow-sm">
                            <div class="icon mx-auto mb-15">
                                <i class="flaticon-email-marketing"></i>
                            </div>
                            <div class="content">
                                <span class="title d-block mb-1">Email</span>
                                <span class="text">
                                    <a href="mailto:{{ $setting->email }}">{{ $setting->email }}</a>
                                </span>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="contact-info-item justify-content-center flex-column text-center border rounded-3 py-4 px-3 h-100 bg-white shadow-sm">
                            <div class="icon mx-auto mb-15">
                                <i class="flaticon-call"></i>
                            </div>
                            <div class="content">
                                <span class="title d-block mb-1">Phone</span>
                                <span class="text">
                                    <a href="tel:{{ preg_replace('/\s+/', '', $setting->phone ?? '') }}">{{ $setting->phone }}</a>
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row justify-content-center mb-55 wow fadeInUp delay-0-2s">
                    <div class="col-xl-10 col-lg-11">
                        <div class="border rounded-3 p-4 p-md-5 bg-white shadow-sm">
                            <div class="section-title mb-25 text-center">
                                <span class="isange-section__eyebrow">{{ $cs['channels_eyebrow'] ?? 'Book or message us' }}</span>
                                <h2 class="mb-0">{{ $cs['channels_title'] ?? 'Choose Your Channel' }}</h2>
                                @if (! empty($cs['channels_intro']))
                                    <p class="text-muted mt-3 mb-0">{{ $cs['channels_intro'] }}</p>
                                @endif
                            </div>
                            @include('frontend.includes.booking-channels-grid')
                        </div>
                    </div>
                </div>
            </div>
            <div class="bg-lines for-bg-white">
               <span></span><span></span>
               <span></span><span></span>
               <span></span><span></span>
               <span></span><span></span>
               <span></span><span></span>
            </div>
        </section>

        <div class="contact-page-map pb-120 rpb-90 wow fadeInUp delay-0-2s">
            <div class="container-fluid">
                <div class="our-location ma-map-embed">
                    @if (! empty($setting->google_map_embed))
                        {!! $setting->google_map_embed !!}
                    @else
                        <iframe src="https://www.google.com/maps?q={{ urlencode(($setting->company ?? 'Isange Paradise Resort').', Musanze, Rwanda') }}&output=embed" width="600" height="450" style="border:0;width: 100%;" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="Map to {{ $setting->company ?? 'Isange Paradise Resort' }}"></iframe>
                    @endif
                </div>
            </div>
        </div>

        @include('frontend.includes.reserve-section', [
            'from' => 'contact',
            'eyebrow' => $cs['reserve_eyebrow'] ?? null,
            'title' => $cs['reserve_title'] ?? null,
            'intro' => $cs['reserve_intro'] ?? null,
        ])

        @include('frontend.includes.youtube-stories-widget', ['variant' => 'white'])

@endsection
