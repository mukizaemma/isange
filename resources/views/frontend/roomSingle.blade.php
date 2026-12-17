@extends('layouts.frontbase')

@section('content')

@include('frontend.includes.page-header', [
    'pageKey' => 'rooms',
    'title' => $room->roomName,
    'imageUrl' => ! empty($room->image)
        ? asset('storage/images/rooms/'.$room->image)
        : null,
])

<section class="product-details pt-100 rpt-70 pb-80 rel z-1">
    <div class="container">
        <div class="row gap-90">
            <div class="col-lg-6">
                <div class="product-details-images wow fadeInLeft delay-0-2s">
                    <div class="tab-content preview-images">
                        <div class="tab-pane fade preview-item active show" id="preview1">
                            <img src="{{ asset('storage/images/rooms/' . $room->image) }}" alt="{{ $room->roomName }}">
                        </div>
                        @foreach ($images as $index => $image)
                            <div class="tab-pane fade preview-item" id="preview{{ $index + 2 }}">
                                <img src="{{ asset('storage/images/rooms/' . $image->image) }}" alt="{{ $room->roomName }}">
                            </div>
                        @endforeach
                    </div>
                    @if ($images->isNotEmpty())
                        <div class="nav thumb-images rmb-20">
                            <a href="#preview1" data-bs-toggle="tab" class="thumb-item active show">
                                <img src="{{ asset('storage/images/rooms/' . $room->image) }}" alt="Thumb">
                            </a>
                            @foreach ($images as $index => $image)
                                <a href="#preview{{ $index + 2 }}" data-bs-toggle="tab" class="thumb-item">
                                    <img src="{{ asset('storage/images/rooms/' . $image->image) }}" alt="Thumb">
                                </a>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
            <div class="col-lg-6">
                <div class="product-details-content mt-35 rmt-55 wow fadeInRight delay-0-2s">
                    <h2 class="mb-4">{{ $room->roomName }}</h2>
                    @include('frontend.includes.room-price', ['room' => $room])
                    @if ($room->maxGuests())
                        <p class="home-room-card__sleeps"><i class="fas fa-user-friends" aria-hidden="true"></i> Sleeps up to {{ $room->maxGuests() }} {{ \Illuminate\Support\Str::plural('guest', $room->maxGuests()) }}</p>
                    @endif
                    @if (! empty(trim(strip_tags($room->description ?? ''))))
                        <div class="room-description prose">
                            {!! $room->description !!}
                        </div>
                    @endif
                    <div class="d-flex flex-wrap gap-2 mt-4">
                        <button type="button" class="theme-btn"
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
                        <a href="#reserve" class="theme-btn style-three">Request this room</a>
                    </div>
                    @if ($room->amenityOptions->isNotEmpty())
                        <div class="isange-room-amenities mt-4">
                            <h3 class="isange-room-amenities__title">Room amenities</h3>
                            <ul class="isange-room-amenities__list">
                                @foreach ($room->amenityOptions as $amenity)
                                    <li><i class="fas fa-check" aria-hidden="true"></i> {{ $amenity->label }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                    <ul class="isange-room-trust mt-4">
                        <li><i class="fas fa-tags" aria-hidden="true"></i> Best rate when you book direct</li>
                        <li><i class="fas fa-envelope-open-text" aria-hidden="true"></i> Confirmed by email · pay at the hotel</li>
                    </ul>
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

@include('frontend.includes.reserve-section', [
    'from' => 'room',
    'selectedRoom' => $room,
    'title' => 'Request '.$room->roomName,
])

@include('frontend.includes.book-direct-cta', ['bookHref' => '#reserve'])

@endsection
