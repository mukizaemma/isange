@extends('layouts.frontbase')

@section('content')

@php
    $page = \App\Support\PageContent::get('experiences', $pageHeaders ?? collect());
    $experiences = $page['sections']['items'] ?? [];
@endphp

@include('frontend.includes.page-header', ['pageKey' => 'experiences'])

<section class="isange-section rel z-1 bgc-white">
    <div class="container">
        @if (! empty($page['intro_html']))
        <div class="row justify-content-center mb-50">
            <div class="col-lg-8 text-center wow fadeInUp">
                <div class="welcome-prose">{!! $page['intro_html'] !!}</div>
            </div>
        </div>
        @endif

        <div class="row g-4">
            @foreach ($experiences as $exp)
            <div class="col-md-6 col-lg-4 wow fadeInUp delay-0-2s" id="{{ $exp['id'] ?? '' }}">
                <article class="isange-impact-card isange-exp-card h-100">
                    <span class="isange-exp-card__icon"><i class="fas {{ $exp['icon'] ?? 'fa-star' }}" aria-hidden="true"></i></span>
                    <h3>{{ $exp['title'] ?? '' }}</h3>
                    <p class="mb-3">{{ $exp['text'] ?? '' }}</p>
                    <div class="d-flex flex-wrap gap-2 align-items-center">
                        @include('frontend.includes.stay-add-experience-btn', [
                            'expId' => $exp['id'] ?? '',
                            'expTitle' => $exp['title'] ?? '',
                            'expIcon' => $exp['icon'] ?? 'fa-star',
                        ])
                        <a href="#reserve" class="isange-exp-card__ask">Ask us to arrange it <i class="far fa-angle-right" aria-hidden="true"></i></a>
                    </div>
                </article>
            </div>
            @endforeach
        </div>

        <div class="isange-cta-row mt-60 wow fadeInUp">
            <a href="{{ route('booking.checkout') }}" class="theme-btn">Add a room &amp; book <i class="far fa-angle-right"></i></a>
            <a href="#reserve" class="theme-btn style-three">Request your stay <i class="far fa-angle-right"></i></a>
        </div>
    </div>
</section>

@include('frontend.includes.reserve-section', [
    'from' => 'experiences',
    'eyebrow' => $page['sections']['reserve_eyebrow'] ?? null,
    'title' => $page['sections']['reserve_title'] ?? null,
    'intro' => $page['sections']['reserve_intro'] ?? null,
])

@include('frontend.includes.youtube-stories-widget', ['variant' => 'cream'])

@include('frontend.includes.book-direct-cta', ['bookHref' => '#reserve'])

@endsection
