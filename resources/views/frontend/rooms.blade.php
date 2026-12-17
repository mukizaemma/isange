@extends('layouts.frontbase')

@section('content')

@php
    $activeTab = $activeTab ?? 'rooms';
    $roomsPage = \App\Support\PageContent::get('rooms', $pageHeaders ?? collect());
    $sections = $roomsPage['sections'];

    if ($activeTab === 'apartments') {
        $bannerTitle = $sections['apartments_title'] ?? 'Apartments';
        $bannerSubtitle = $sections['apartments_intro'] ?? '';
    } else {
        $bannerTitle = $sections['rooms_title'] ?? 'Rooms';
        $bannerSubtitle = $sections['rooms_intro'] ?? '';
    }
@endphp

@include('frontend.includes.page-header', [
    'pageKey' => 'rooms',
    'title' => $bannerTitle,
    'subtitle' => $bannerSubtitle,
])

@include('frontend.layouts.rooms')

@php $included = array_values(array_filter($sections['included_items'] ?? [], fn ($i) => trim((string) ($i['title'] ?? '')) !== '')); @endphp
@if ($included !== [])
<section class="isange-section isange-section--cream isange-included rel z-1">
    <div class="container">
        <div class="row justify-content-center text-center mb-40">
            <div class="col-lg-8 wow fadeInUp">
                <span class="isange-section__eyebrow">{{ $sections['included_eyebrow'] ?? 'Every stay' }}</span>
                <h2>{{ $sections['included_title'] ?? 'Included with your room' }}</h2>
            </div>
        </div>
        <ul class="isange-included__list">
            @foreach ($included as $i => $item)
                <li class="isange-included__item wow fadeInUp delay-0-{{ min(1 + $i % 4, 5) }}s">
                    <i class="fas {{ $item['icon'] ?? 'fa-check' }}" aria-hidden="true"></i>
                    <span>{{ $item['title'] }}</span>
                </li>
            @endforeach
        </ul>
    </div>
</section>
@endif

@include('frontend.includes.reserve-section', ['from' => 'rooms', 'bookingRooms' => $rooms])

@include('frontend.includes.book-direct-cta', ['bookHref' => '#reserve'])

@endsection
