@extends('layouts.adminbase')

@section('title', 'Website content')

@section('sidebar')
    @parent
@endsection

@section('content')
<div id="layoutSidenav">
    <div id="layoutSidenav_nav">
        @include('admin.includes.sidenav')
    </div>
    <div id="layoutSidenav_content">
        <main>
            <div class="container-fluid px-4 py-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <div>
                        <h1 class="h3 mb-1">Website content</h1>
                        <p class="text-muted mb-0">Edit banners, captions, and page copy. Dynamic lists (rooms, menu, gallery) stay in their own admin sections.</p>
                    </div>
                    @if (session('success'))
                        <div class="alert alert-success mb-0 py-2">{{ session('success') }}</div>
                    @endif
                </div>

                <form action="{{ route('siteContent.save') }}" method="POST" enctype="multipart/form-data">
                    @csrf

                    <ul class="nav nav-tabs flex-wrap" id="siteContentTabs" role="tablist">
                        @foreach ($tabOrder as $i => $tabKey)
                            @if ($headers->has($tabKey))
                                @php $label = $headers[$tabKey]->label; @endphp
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link {{ $i === 0 ? 'active' : '' }}" id="tab-{{ $tabKey }}-btn" data-bs-toggle="tab" data-bs-target="#tab-{{ $tabKey }}" type="button" role="tab">{{ $label }}</button>
                                </li>
                            @endif
                        @endforeach
                    </ul>

                    <div class="tab-content border border-top-0 bg-white p-4 rounded-bottom shadow-sm" id="siteContentTabsContent">
                        @foreach ($tabOrder as $i => $tabKey)
                            @if (! $headers->has($tabKey))
                                @continue
                            @endif
                            @php
                                $page = \App\Support\PageContent::get($tabKey, $headers);
                                $s = $page['sections'];
                            @endphp
                            <div class="tab-pane fade {{ $i === 0 ? 'show active' : '' }}" id="tab-{{ $tabKey }}" role="tabpanel">

                                @if ($tabKey !== 'global')
                                    @include('admin.site-content._banner-fields', ['pageKey' => $tabKey, 'pageData' => $page])
                                @endif

                                @if (in_array($tabKey, ['home', 'about', 'rooms', 'experiences', 'future4kids', 'contact', 'facilities', 'dining', 'services', 'gallery', 'blogs', 'booking', 'terms', 'global'], true))
                                    <div class="mb-3">
                                        <label class="form-label">Intro / lead text</label>
                                        <textarea class="form-control js-summernote" name="pages[{{ $tabKey }}][intro_html]" rows="4">{{ old("pages.{$tabKey}.intro_html", $page['intro_html']) }}</textarea>
                                    </div>
                                @endif

                                @if ($tabKey === 'global')
                                    <div class="mb-3">
                                        <label class="form-label">Header location line</label>
                                        <input type="text" class="form-control" name="pages[global][sections][header_tagline]" value="{{ old('pages.global.sections.header_tagline', $s['header_tagline'] ?? '') }}">
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Footer description</label>
                                        <textarea class="form-control" name="pages[global][sections][footer_blurb]" rows="3">{{ old('pages.global.sections.footer_blurb', $s['footer_blurb'] ?? '') }}</textarea>
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Amenities band — title</label>
                                        <input type="text" class="form-control" name="pages[global][sections][amenities_title]" value="{{ old('pages.global.sections.amenities_title', $s['amenities_title'] ?? '') }}">
                                    </div>
                                    <div class="mb-3">
                                        <label class="form-label">Amenities band — lead</label>
                                        <textarea class="form-control" name="pages[global][sections][amenities_lead]" rows="2">{{ old('pages.global.sections.amenities_lead', $s['amenities_lead'] ?? '') }}</textarea>
                                    </div>
                                    @php $amenityItems = $s['amenities_items'] ?? []; @endphp
                                    <p class="small text-muted">Amenities cards (emoji, title, text, link path e.g. /dining)</p>
                                    @for ($a = 0; $a < 9; $a++)
                                        @php $item = $amenityItems[$a] ?? ['emoji'=>'','title'=>'','text'=>'','href'=>'']; @endphp
                                        <div class="row g-2 mb-2 border-bottom pb-2">
                                            <div class="col-md-1"><input type="text" class="form-control form-control-sm" name="pages[global][sections][amenities_items][{{ $a }}][emoji]" value="{{ $item['emoji'] ?? '' }}" placeholder="🌿"></div>
                                            <div class="col-md-3"><input type="text" class="form-control form-control-sm" name="pages[global][sections][amenities_items][{{ $a }}][title]" value="{{ $item['title'] ?? '' }}" placeholder="Title"></div>
                                            <div class="col-md-4"><input type="text" class="form-control form-control-sm" name="pages[global][sections][amenities_items][{{ $a }}][text]" value="{{ $item['text'] ?? '' }}" placeholder="Description"></div>
                                            <div class="col-md-4"><input type="text" class="form-control form-control-sm" name="pages[global][sections][amenities_items][{{ $a }}][href]" value="{{ $item['href'] ?? '' }}" placeholder="/dining"></div>
                                        </div>
                                    @endfor
                                @endif

                                @if ($tabKey === 'home')
                                    <hr>
                                    <h6 class="fw-semibold">Home page sections</h6>
                                    <div class="row g-2 mb-3">
                                        <div class="col-12"><label class="form-label small">Booking bar under the slider — title</label><input type="text" class="form-control form-control-sm" name="pages[home][sections][booking_bar_title]" value="{{ $s['booking_bar_title'] ?? '' }}"></div>
                                    </div>
                                    <p class="small text-muted mb-2">Highlights strip under the booking bar (short figure + label, e.g. “15 min” / “drive to the Volcanoes National Park office”)</p>
                                    @for ($h = 0; $h < 4; $h++)
                                        @php $hl = ($s['highlights'] ?? [])[$h] ?? []; @endphp
                                        <div class="row g-2 mb-2">
                                            <div class="col-md-3"><input type="text" class="form-control form-control-sm" name="pages[home][sections][highlights][{{ $h }}][value]" value="{{ $hl['value'] ?? '' }}" placeholder="15 min"></div>
                                            <div class="col-md-9"><input type="text" class="form-control form-control-sm" name="pages[home][sections][highlights][{{ $h }}][label]" value="{{ $hl['label'] ?? '' }}" placeholder="Label"></div>
                                        </div>
                                    @endfor
                                    <div class="row g-2 mb-3 mt-1">
                                        <div class="col-md-4"><label class="form-label small">About block — eyebrow</label><input type="text" class="form-control form-control-sm" name="pages[home][sections][about_eyebrow]" value="{{ $s['about_eyebrow'] ?? '' }}"></div>
                                        <div class="col-md-8"><label class="form-label small">About block — title</label><input type="text" class="form-control form-control-sm" name="pages[home][sections][about_title]" value="{{ $s['about_title'] ?? '' }}"></div>
                                        <div class="col-md-4"><label class="form-label small">Accommodation — eyebrow</label><input type="text" class="form-control form-control-sm" name="pages[home][sections][accommodation_eyebrow]" value="{{ $s['accommodation_eyebrow'] ?? '' }}"></div>
                                        <div class="col-md-8"><label class="form-label small">Accommodation — title</label><input type="text" class="form-control form-control-sm" name="pages[home][sections][accommodation_title]" value="{{ $s['accommodation_title'] ?? '' }}"></div>
                                        <div class="col-12"><label class="form-label small">Accommodation intro</label><input type="text" class="form-control form-control-sm" name="pages[home][sections][accommodation_intro]" value="{{ $s['accommodation_intro'] ?? '' }}"></div>
                                        <div class="col-12"><label class="form-label small">Accommodation footnote</label><input type="text" class="form-control form-control-sm" name="pages[home][sections][accommodation_footnote]" value="{{ $s['accommodation_footnote'] ?? '' }}"></div>
                                        <div class="col-md-4"><label class="form-label small">Why stay — eyebrow</label><input type="text" class="form-control form-control-sm" name="pages[home][sections][why_eyebrow]" value="{{ $s['why_eyebrow'] ?? '' }}"></div>
                                        <div class="col-md-8"><label class="form-label small">Why stay — title</label><input type="text" class="form-control form-control-sm" name="pages[home][sections][why_title]" value="{{ $s['why_title'] ?? '' }}"></div>
                                    </div>
                                    <div class="mb-2"><label class="form-label small">Why stay — intro</label><input type="text" class="form-control form-control-sm" name="pages[home][sections][why_intro]" value="{{ $s['why_intro'] ?? '' }}"></div>
                                    <p class="small text-muted mb-2">Why stay cards — up to 8 (Font Awesome icon class, e.g. fa-leaf, fa-tags, fa-clock, fa-dove). Leave a row empty to hide it.</p>
                                    @for ($w = 0; $w < 8; $w++)
                                        @php $card = ($s['why_cards'] ?? [])[$w] ?? []; @endphp
                                        <div class="row g-2 mb-2">
                                            <div class="col-md-2"><input type="text" class="form-control form-control-sm" name="pages[home][sections][why_cards][{{ $w }}][icon]" value="{{ $card['icon'] ?? '' }}" placeholder="fa-leaf"></div>
                                            <div class="col-md-3"><input type="text" class="form-control form-control-sm" name="pages[home][sections][why_cards][{{ $w }}][title]" value="{{ $card['title'] ?? '' }}" placeholder="Title"></div>
                                            <div class="col-md-7"><input type="text" class="form-control form-control-sm" name="pages[home][sections][why_cards][{{ $w }}][text]" value="{{ $card['text'] ?? '' }}" placeholder="Text"></div>
                                        </div>
                                    @endfor
                                    <div class="row g-2 mt-2">
                                        <div class="col-md-4"><label class="form-label small">Experiences — eyebrow</label><input type="text" class="form-control form-control-sm" name="pages[home][sections][experiences_eyebrow]" value="{{ $s['experiences_eyebrow'] ?? '' }}"></div>
                                        <div class="col-md-8"><label class="form-label small">Experiences — title</label><input type="text" class="form-control form-control-sm" name="pages[home][sections][experiences_title]" value="{{ $s['experiences_title'] ?? '' }}"></div>
                                        <div class="col-12"><label class="form-label small">Experiences intro</label><input type="text" class="form-control form-control-sm" name="pages[home][sections][experiences_intro]" value="{{ $s['experiences_intro'] ?? '' }}"></div>
                                        <div class="col-md-4"><label class="form-label small">Events — eyebrow</label><input type="text" class="form-control form-control-sm" name="pages[home][sections][events_eyebrow]" value="{{ $s['events_eyebrow'] ?? '' }}"></div>
                                        <div class="col-md-8"><label class="form-label small">Events — title</label><input type="text" class="form-control form-control-sm" name="pages[home][sections][events_title]" value="{{ $s['events_title'] ?? '' }}"></div>
                                        <div class="col-md-8"><label class="form-label small">Events — intro</label><input type="text" class="form-control form-control-sm" name="pages[home][sections][events_intro]" value="{{ $s['events_intro'] ?? '' }}"></div>
                                        <div class="col-md-4"><label class="form-label small">Events — capacity line</label><input type="text" class="form-control form-control-sm" name="pages[home][sections][events_capacity]" value="{{ $s['events_capacity'] ?? '' }}"></div>
                                        @for ($e = 0; $e < 6; $e++)
                                            <div class="col-md-2"><input type="text" class="form-control form-control-sm" name="pages[home][sections][events_types][{{ $e }}]" value="{{ ($s['events_types'] ?? [])[$e] ?? '' }}" placeholder="Event type {{ $e + 1 }}"></div>
                                        @endfor
                                        <div class="col-md-4"><label class="form-label small">Booking form — eyebrow</label><input type="text" class="form-control form-control-sm" name="pages[home][sections][reserve_eyebrow]" value="{{ $s['reserve_eyebrow'] ?? '' }}"></div>
                                        <div class="col-md-8"><label class="form-label small">Booking form — title</label><input type="text" class="form-control form-control-sm" name="pages[home][sections][reserve_title]" value="{{ $s['reserve_title'] ?? '' }}"></div>
                                        <div class="col-md-8"><label class="form-label small">Booking form — intro</label><input type="text" class="form-control form-control-sm" name="pages[home][sections][reserve_intro]" value="{{ $s['reserve_intro'] ?? '' }}"></div>
                                        <div class="col-md-4"><label class="form-label small">Booking form — note under button</label><input type="text" class="form-control form-control-sm" name="pages[home][sections][reserve_note]" value="{{ $s['reserve_note'] ?? '' }}"></div>
                                        <div class="col-12"><p class="small text-muted mb-0">The ticked list beside the booking form uses the <strong>Booking</strong> tab’s “Benefits of booking with us” lines.</p></div>
                                        <div class="col-md-4"><label class="form-label small">Reviews — title</label><input type="text" class="form-control form-control-sm" name="pages[home][sections][reviews_title]" value="{{ $s['reviews_title'] ?? '' }}"></div>
                                        <div class="col-md-8"><label class="form-label small">Reviews — text (links come from Settings → TripAdvisor / Google)</label><input type="text" class="form-control form-control-sm" name="pages[home][sections][reviews_text]" value="{{ $s['reviews_text'] ?? '' }}"></div>
                                        <div class="col-md-6"><label class="form-label small">CTA — title</label><input type="text" class="form-control form-control-sm" name="pages[home][sections][cta_title]" value="{{ $s['cta_title'] ?? '' }}"></div>
                                        <div class="col-md-6"><label class="form-label small">CTA — text</label><input type="text" class="form-control form-control-sm" name="pages[home][sections][cta_text]" value="{{ $s['cta_text'] ?? '' }}"></div>
                                    </div>
                                    <p class="small text-muted mt-3 mb-0">Home hero slides: use <strong>Home slider</strong> in the sidebar.</p>
                                @endif

                                @if ($tabKey === 'about')
                                    <hr>
                                    <div class="row g-2">
                                        <div class="col-md-4"><label class="form-label small">Story eyebrow</label><input type="text" class="form-control form-control-sm" name="pages[about][sections][story_eyebrow]" value="{{ $s['story_eyebrow'] ?? '' }}"></div>
                                        <div class="col-md-8"><label class="form-label small">Story title</label><input type="text" class="form-control form-control-sm" name="pages[about][sections][story_title]" value="{{ $s['story_title'] ?? '' }}"></div>
                                        <div class="col-md-4"><label class="form-label small">Team eyebrow</label><input type="text" class="form-control form-control-sm" name="pages[about][sections][team_eyebrow]" value="{{ $s['team_eyebrow'] ?? '' }}"></div>
                                        <div class="col-md-8"><label class="form-label small">Team title</label><input type="text" class="form-control form-control-sm" name="pages[about][sections][team_title]" value="{{ $s['team_title'] ?? '' }}"></div>
                                        <div class="col-12"><label class="form-label small">Team intro</label><textarea class="form-control form-control-sm" name="pages[about][sections][team_intro]" rows="2">{{ $s['team_intro'] ?? '' }}</textarea></div>
                                    </div>
                                    <p class="small text-muted mt-2">Extended welcome text can also be edited under <strong>About content</strong> or in intro above.</p>
                                @endif

                                @if ($tabKey === 'experiences')
                                    <hr>
                                    <p class="small text-muted">Experience cards</p>
                                    @php $items = $s['items'] ?? []; @endphp
                                    @for ($e = 0; $e < 9; $e++)
                                        @php $item = $items[$e] ?? []; @endphp
                                        <div class="row g-2 mb-2 border-bottom pb-2">
                                            <div class="col-md-2"><input type="text" class="form-control form-control-sm" name="pages[experiences][sections][items][{{ $e }}][id]" value="{{ $item['id'] ?? '' }}" placeholder="id"></div>
                                            <div class="col-md-2"><input type="text" class="form-control form-control-sm" name="pages[experiences][sections][items][{{ $e }}][icon]" value="{{ $item['icon'] ?? '' }}" placeholder="fa-paw"></div>
                                            <div class="col-md-3"><input type="text" class="form-control form-control-sm" name="pages[experiences][sections][items][{{ $e }}][title]" value="{{ $item['title'] ?? '' }}" placeholder="Title"></div>
                                            <div class="col-md-5"><input type="text" class="form-control form-control-sm" name="pages[experiences][sections][items][{{ $e }}][text]" value="{{ $item['text'] ?? '' }}" placeholder="Description"></div>
                                        </div>
                                    @endfor
                                    <h6 class="fw-semibold mt-3">Booking form section on this page</h6>
                                    <div class="row g-2 mb-3">
                                        <div class="col-md-4"><label class="form-label small">Eyebrow</label><input type="text" class="form-control form-control-sm" name="pages[experiences][sections][reserve_eyebrow]" value="{{ $s['reserve_eyebrow'] ?? '' }}"></div>
                                        <div class="col-md-8"><label class="form-label small">Title</label><input type="text" class="form-control form-control-sm" name="pages[experiences][sections][reserve_title]" value="{{ $s['reserve_title'] ?? '' }}"></div>
                                        <div class="col-12"><label class="form-label small">Intro</label><input type="text" class="form-control form-control-sm" name="pages[experiences][sections][reserve_intro]" value="{{ $s['reserve_intro'] ?? '' }}"></div>
                                    </div>
                                @endif

                                @if ($tabKey === 'future4kids')
                                    <hr>
                                    <div class="row g-2 mb-3">
                                        <div class="col-md-4"><input type="text" class="form-control form-control-sm" name="pages[future4kids][sections][mission_eyebrow]" value="{{ $s['mission_eyebrow'] ?? '' }}" placeholder="Mission eyebrow"></div>
                                        <div class="col-md-8"><input type="text" class="form-control form-control-sm" name="pages[future4kids][sections][mission_title]" value="{{ $s['mission_title'] ?? '' }}" placeholder="Mission title"></div>
                                        <div class="col-12"><textarea class="form-control form-control-sm" name="pages[future4kids][sections][mission_lead]" rows="2" placeholder="Mission lead">{{ $s['mission_lead'] ?? '' }}</textarea></div>
                                        <div class="col-12"><textarea class="form-control form-control-sm js-summernote-sm" name="pages[future4kids][sections][mission_text]" rows="2">{{ $s['mission_text'] ?? '' }}</textarea></div>
                                    </div>
                                    <label class="form-label small">Mission bullets (one per line)</label>
                                    <textarea class="form-control mb-3" name="pages[future4kids][sections][mission_bullets_text]" rows="5">@foreach ($s['mission_bullets'] ?? [] as $bullet){{ $bullet }}
@endforeach</textarea>
                                    <div class="row g-2 mb-3">
                                        <div class="col-md-6"><input type="text" class="form-control form-control-sm" name="pages[future4kids][sections][impact_title]" value="{{ $s['impact_title'] ?? '' }}" placeholder="Impact box title"></div>
                                        <div class="col-md-6"><textarea class="form-control form-control-sm" name="pages[future4kids][sections][impact_text]" rows="2">{{ $s['impact_text'] ?? '' }}</textarea></div>
                                    </div>
                                    <div class="row g-2 mb-2">
                                        <div class="col-md-4"><input type="text" class="form-control form-control-sm" name="pages[future4kids][sections][shop_eyebrow]" value="{{ $s['shop_eyebrow'] ?? '' }}" placeholder="Shop eyebrow"></div>
                                        <div class="col-md-8"><input type="text" class="form-control form-control-sm" name="pages[future4kids][sections][shop_title]" value="{{ $s['shop_title'] ?? '' }}" placeholder="Shop title"></div>
                                        <div class="col-12"><textarea class="form-control form-control-sm" name="pages[future4kids][sections][shop_intro]" rows="2">{{ $s['shop_intro'] ?? '' }}</textarea></div>
                                    </div>
                                    @for ($sh = 0; $sh < 4; $sh++)
                                        @php $shop = ($s['shop_items'] ?? [])[$sh] ?? []; @endphp
                                        <div class="row g-2 mb-2">
                                            <div class="col-md-2"><input type="text" class="form-control form-control-sm" name="pages[future4kids][sections][shop_items][{{ $sh }}][icon]" value="{{ $shop['icon'] ?? '' }}"></div>
                                            <div class="col-md-4"><input type="text" class="form-control form-control-sm" name="pages[future4kids][sections][shop_items][{{ $sh }}][title]" value="{{ $shop['title'] ?? '' }}"></div>
                                            <div class="col-md-6"><input type="text" class="form-control form-control-sm" name="pages[future4kids][sections][shop_items][{{ $sh }}][text]" value="{{ $shop['text'] ?? '' }}"></div>
                                        </div>
                                    @endfor
                                @endif

                                @if ($tabKey === 'rooms')
                                    <hr>
                                    <h6 class="fw-semibold">Rooms tab</h6>
                                    <div class="row g-2 mb-3">
                                        <div class="col-md-6">
                                            <label class="form-label small">Banner heading</label>
                                            <input type="text" class="form-control" name="pages[rooms][sections][rooms_title]" value="{{ $s['rooms_title'] ?? 'Rooms' }}">
                                        </div>
                                        <div class="col-12">
                                            <label class="form-label small">Banner caption</label>
                                            <textarea class="form-control" name="pages[rooms][sections][rooms_intro]" rows="2">{{ $s['rooms_intro'] ?? '' }}</textarea>
                                        </div>
                                    </div>
                                    <h6 class="fw-semibold">Apartments tab</h6>
                                    <div class="row g-2 mb-3">
                                        <div class="col-md-6">
                                            <label class="form-label small">Banner heading</label>
                                            <input type="text" class="form-control" name="pages[rooms][sections][apartments_title]" value="{{ $s['apartments_title'] ?? 'Apartments' }}">
                                        </div>
                                        <div class="col-12">
                                            <label class="form-label small">Banner caption</label>
                                            <textarea class="form-control" name="pages[rooms][sections][apartments_intro]" rows="2">{{ $s['apartments_intro'] ?? '' }}</textarea>
                                        </div>
                                    </div>
                                    <h6 class="fw-semibold">“Included with your room” strip</h6>
                                    <div class="row g-2 mb-2">
                                        <div class="col-md-4"><label class="form-label small">Eyebrow</label><input type="text" class="form-control form-control-sm" name="pages[rooms][sections][included_eyebrow]" value="{{ $s['included_eyebrow'] ?? '' }}"></div>
                                        <div class="col-md-8"><label class="form-label small">Title</label><input type="text" class="form-control form-control-sm" name="pages[rooms][sections][included_title]" value="{{ $s['included_title'] ?? '' }}"></div>
                                    </div>
                                    <p class="small text-muted mb-2">Items (Font Awesome icon e.g. fa-wifi, and a short label). Leave a row empty to hide it.</p>
                                    @for ($inc = 0; $inc < 8; $inc++)
                                        @php $incItem = ($s['included_items'] ?? [])[$inc] ?? []; @endphp
                                        <div class="row g-2 mb-2">
                                            <div class="col-md-3"><input type="text" class="form-control form-control-sm" name="pages[rooms][sections][included_items][{{ $inc }}][icon]" value="{{ $incItem['icon'] ?? '' }}" placeholder="fa-wifi"></div>
                                            <div class="col-md-9"><input type="text" class="form-control form-control-sm" name="pages[rooms][sections][included_items][{{ $inc }}][title]" value="{{ $incItem['title'] ?? '' }}" placeholder="Free Wi-Fi"></div>
                                        </div>
                                    @endfor
                                    <p class="small text-muted mb-0">Listings are managed under <strong>Rooms</strong> in the sidebar. The shared banner image above applies to both tabs. The booking form and closing banner on this page use the texts from the <strong>Home</strong> tab.</p>
                                @endif

                                @if ($tabKey === 'booking')
                                    <hr>
                                    <h6 class="fw-semibold">Confirm booking — details beside the steps</h6>
                                    <p class="small text-muted">These sit on the same row as Stay, Guest, and Confirm. Change a line to edit it, or add a new line to add an item. Start a line with <code>*</code> for a highlighted note (e.g. <code>*Subject to availability</code>).</p>
                                    <div class="mb-3">
                                        <label class="form-label">Benefits heading</label>
                                        <input type="text" class="form-control" name="pages[booking][sections][benefits_heading]" value="{{ old('pages.booking.sections.benefits_heading', $s['benefits_heading'] ?? '') }}">
                                    </div>
                                    @php
                                        $benefitsLinesDefault = collect($s['benefits_lines'] ?? [])
                                            ->map(function ($line) {
                                                $t = is_array($line) ? ($line['text'] ?? '') : (string) $line;
                                                $type = is_array($line) ? ($line['type'] ?? 'bullet') : 'bullet';

                                                return ($type === 'note' ? '*' : '').$t;
                                            })
                                            ->implode("\n");
                                        $benefitsLinesForTextarea = old('pages.booking.sections.benefits_lines_text', $benefitsLinesDefault);
                                    @endphp
                                    <div class="mb-3">
                                        <label class="form-label">Benefits list (one line per item)</label>
                                        <textarea class="form-control font-monospace" name="pages[booking][sections][benefits_lines_text]" rows="10">{{ $benefitsLinesForTextarea }}</textarea>
                                    </div>
                                @endif

                                @if ($tabKey === 'facilities')
                                    <hr>
                                    <div class="row g-2 mb-3">
                                        <div class="col-md-5"><label class="form-label small">Facilities list — title</label><input type="text" class="form-control form-control-sm" name="pages[facilities][sections][grid_title]" value="{{ $s['grid_title'] ?? '' }}"></div>
                                        <div class="col-md-7"><label class="form-label small">Facilities list — intro</label><input type="text" class="form-control form-control-sm" name="pages[facilities][sections][grid_intro]" value="{{ $s['grid_intro'] ?? '' }}"></div>
                                    </div>
                                @endif

                                @if ($tabKey === 'contact')
                                    <hr>
                                    <h6 class="fw-semibold">Booking channels box</h6>
                                    <div class="row g-2 mb-3">
                                        <div class="col-md-4"><label class="form-label small">Eyebrow</label><input type="text" class="form-control form-control-sm" name="pages[contact][sections][channels_eyebrow]" value="{{ $s['channels_eyebrow'] ?? '' }}"></div>
                                        <div class="col-md-8"><label class="form-label small">Title</label><input type="text" class="form-control form-control-sm" name="pages[contact][sections][channels_title]" value="{{ $s['channels_title'] ?? '' }}"></div>
                                        <div class="col-12"><label class="form-label small">Intro</label><input type="text" class="form-control form-control-sm" name="pages[contact][sections][channels_intro]" value="{{ $s['channels_intro'] ?? '' }}"></div>
                                    </div>
                                    <h6 class="fw-semibold mt-3">Booking form section</h6>
                                    <div class="row g-2 mb-3">
                                        <div class="col-md-4"><label class="form-label small">Eyebrow</label><input type="text" class="form-control form-control-sm" name="pages[contact][sections][reserve_eyebrow]" value="{{ $s['reserve_eyebrow'] ?? '' }}"></div>
                                        <div class="col-md-8"><label class="form-label small">Title</label><input type="text" class="form-control form-control-sm" name="pages[contact][sections][reserve_title]" value="{{ $s['reserve_title'] ?? '' }}"></div>
                                        <div class="col-12"><label class="form-label small">Intro</label><input type="text" class="form-control form-control-sm" name="pages[contact][sections][reserve_intro]" value="{{ $s['reserve_intro'] ?? '' }}"></div>
                                    </div>
                                @endif

                                @if (in_array($tabKey, ['facilities', 'dining', 'contact', 'booking', 'services', 'gallery', 'blogs'], true))
                                    <div class="mb-3">
                                        <label class="form-label">Page body / extra copy</label>
                                        <textarea class="form-control js-summernote" name="pages[{{ $tabKey }}][body_html]" rows="5">{{ old("pages.{$tabKey}.body_html", $page['body_html']) }}</textarea>
                                        @if ($tabKey === 'facilities')
                                            <p class="small text-muted mt-1">Facility intro also editable in <strong>Site settings → Facilities landing</strong>. Individual facilities in <strong>Facilities</strong>.</p>
                                        @endif
                                        @if ($tabKey === 'dining')
                                            <p class="small text-muted mt-1">Menu items: <strong>Restaurant menu</strong>. Dining intro in <strong>Site settings</strong>.</p>
                                        @endif
                                    </div>
                                @endif

                                @if ($tabKey === 'terms')
                                    <div class="alert alert-info mb-0">
                                        <i class="fas fa-info-circle me-1"></i>
                                        Terms &amp; conditions text is edited in one place:
                                        <a href="{{ route('setting') }}#tab-terms" class="alert-link fw-semibold">Site settings → Terms &amp; conditions</a>.
                                        Use the banner fields above for the page heading, caption, and hero image only.
                                    </div>
                                @endif

                            </div>
                        @endforeach
                    </div>

                    <div class="mt-4">
                        <button type="submit" class="btn btn-primary btn-lg"><i class="fas fa-save me-1"></i> Save all website content</button>
                    </div>
                </form>
            </div>
        </main>
    </div>
</div>
@endsection

@section('scripts')
<script>
    $(function () {
        if ($.fn.summernote) {
            $('.js-summernote').summernote({ height: 180 });
        }
    });
</script>
@endsection
