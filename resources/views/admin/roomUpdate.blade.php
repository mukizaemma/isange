@extends('layouts.adminbase')

@section('title', 'Speakers')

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
            <div class="container-fluid px-4">
                {{-- <h1 class="mt-4">Dashboard</h1> --}}
                <ol class="breadcrumb mb-4">

                </ol>
                <div class="row">
                    @if(session()->has('success'))
                    <div class="arlert alert-success">
                        <button class="close" type="button" data-dismiss="alert">X</button>
                        {{ session()->get('success') }}
                    </div>
                    @endif

                    @if(session()->has('warning'))
                    <div class="arlert alert-warning">
                        <button class="close" type="button" data-dismiss="alert">X</button>
                        {{ session()->get('warning') }}
                    </div>
                    @endif
                    @include('admin.includes.validation-alert')
                </div>

                <div class="card mb-4">
                    <div class="card-header">
                        <a href="{{route('getRooms')}}" class="btn btn-primary">Back</a>
                    </div>
                    <div class="card-body">
                    <form class="form" id="roomUpdateForm" action="{{ route('updateRoom', $room->id) }}" method="POST"
                        enctype="multipart/form-data">
                        @csrf
                        <div class="modal-body">
                            <div class="row mt-3">
                                <div class="col-md-6">
                                    <label for="roomName">Room Name <span class="text-danger">*</span></label>
                                    <input type="text" id="roomName" class="form-control @error('roomName') is-invalid @enderror" value="{{ old('roomName', $room->roomName) }}" name="roomName" required maxlength="255">
                                    @error('roomName')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                                <div class="col-md-3">
                                    <label for="price">Room Price in USD</label>
                                    <input type="text" id="price" class="form-control" value="{{ $room->price }}" name="price">
                                </div>
                                <div class="col-md-3">
                                    <label for="price_rwf">Price (RWF, optional)</label>
                                    <input type="number" step="1" min="0" id="price_rwf" class="form-control" value="{{ $room->price_rwf ?? '' }}" name="price_rwf" placeholder="Exact local amount">
                                </div>
                            </div>

                            @include('admin.includes.room-discount-fields', ['room' => $room, 'discountFieldId' => 'edit'])

                                    <div class="row mt-3">
                                        <div class="col-md-3">
                                            <label for="accommodation_type">Listing type</label>
                                            <select name="accommodation_type" id="accommodation_type" class="form-select @error('accommodation_type') is-invalid @enderror" required>
                                                @foreach ($accommodationTypes as $type)
                                                    <option value="{{ $type }}" @selected(old('accommodation_type', $room->accommodation_type ?? 'room') === $type)>{{ ucfirst($type) }}</option>
                                                @endforeach
                                            </select>
                                            @error('accommodation_type')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                        <div class="col-md-3">
                                            <label for="quantity">Room Size</label>
                                            <input type="text" id="quantity" class="form-control" value="{{ $room->size }}" name="size">

                                        </div>
                                        <div class="col-md-2">
                                            <label for="max_guests">Max Guests <span class="text-danger">*</span></label>
                                            <input type="number" id="max_guests" class="form-control @error('max_guests') is-invalid @enderror" value="{{ old('max_guests', $room->max_guests) }}" name="max_guests" min="1" max="50" step="1" required>
                                            <small class="text-muted">Adults + children combined</small>
                                            @error('max_guests')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                        <div class="col-md-2">
                                            <label for="maxAdults">Max Adults</label>
                                            <input type="number" id="maxAdults" class="form-control @error('maxAdults') is-invalid @enderror" value="{{ old('maxAdults', $room->maxAdults) }}" name="maxAdults" min="1" max="50" step="1" placeholder="Optional">
                                            @error('maxAdults')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                        <div class="col-md-2">
                                            <label for="maxChildren">Max Children</label>
                                            <input type="number" id="maxChildren" class="form-control @error('maxChildren') is-invalid @enderror" value="{{ old('maxChildren', $room->maxChildren) }}" name="maxChildren" min="0" max="50" step="1" placeholder="Optional">
                                            @error('maxChildren')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                    
                                    <div class="row">
                                        <div class="col-lg-12">
                                            <label for="summernote" class="form-label">Description</label>
                                            <textarea id="roomDescription" rows="5" class="form-control" name="description">{!! $room->description !!}</textarea>
                                        </div>
                                    </div>

                                <div class="row">
                                    <div class="col-lg-6 col-sm-12">
                                        <label for="image" class="form-label">Cover Image</label>
                                        <div class="input-group">
                                            <img src="{{ asset('storage/images/rooms/' . $room->image) }}" alt="" width="120px">

                                        </div>
                                    </div>
                                    <div class="col-lg-6 col-sm-12">
                                        <label for="image" class="form-label">Replace cover image @if(empty($room->image))<span class="text-danger">*</span>@endif</label>
                                        <p class="small text-muted mb-1">Leave empty to keep the current image.</p>
                                        <div class="input-group">
                                            <input type="file" name="image" class="form-control @error('image') is-invalid @enderror"
                                                id="image" accept="image/jpeg,image/png,image/gif,image/webp" @if(empty($room->image)) required @endif>
                                            @error('image')
                                                <div class="invalid-feedback d-block">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>

                                </div>

                                <div class="row mt-4">
                                    <div class="col-12">
                                        <label class="form-label fw-bold">Room amenities</label>
                                        <p class="small text-muted">Tick everything this room includes.</p>
                                        <div class="row row-cols-1 row-cols-md-2 g-2">
                                            @foreach ($amenityOptions as $opt)
                                                <div class="col">
                                                    <div class="form-check">
                                                        <input class="form-check-input" type="checkbox" name="amenity_options[]" value="{{ $opt->id }}" id="amenity-opt-{{ $opt->id }}"
                                                            {{ $room->amenityOptions->contains($opt->id) ? 'checked' : '' }}>
                                                        <label class="form-check-label" for="amenity-opt-{{ $opt->id }}">{{ $opt->label }}</label>
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>

                            </div>

                        <div class="form-actions mt-5">
                            <button type="submit" class="btn btn-primary text-black">
                                <i class="fa fa-save"></i> Save Changes
                            </button>

                        </div>
                    </form>
                    </div>
                </div>


            </div>
        </main>
        @include('admin.includes.footer')
    </div>
</div>

@section('scripts')
<script>
$(document).ready(function () {
    function bindRoomDiscountFields(root) {
        root.querySelectorAll('[data-room-discount]').forEach(function (wrap) {
            var toggle = wrap.querySelector('[data-discount-toggle]');
            var typeEl = wrap.querySelector('[data-discount-type]');
            var valueLabel = wrap.querySelector('[data-discount-value-label]');
            var controls = wrap.querySelectorAll('[data-discount-controls]');

            function sync() {
                var on = toggle && toggle.checked;
                controls.forEach(function (el) { el.style.display = on ? '' : 'none'; });
                if (valueLabel && typeEl) {
                    valueLabel.textContent = typeEl.value === 'fixed' ? 'Amount off (USD)' : 'Percent off (%)';
                }
            }

            if (toggle) toggle.addEventListener('change', sync);
            if (typeEl) typeEl.addEventListener('change', sync);
            sync();
        });
    }
    bindRoomDiscountFields(document);

    var updateForm = document.getElementById('roomUpdateForm');
    if (updateForm) {
        updateForm.addEventListener('submit', function (e) {
            var nameEl = document.getElementById('roomName');
            var name = nameEl ? nameEl.value.trim() : '';
            if (!name) {
                e.preventDefault();
                nameEl.classList.add('is-invalid');
                nameEl.focus();
            }
        });
    }

    $('#roomDescription').summernote({
        placeholder: 'Room description…',
        tabsize: 2,
        height: 280,
        toolbar: [
            ['style', ['style']],
            ['font', ['bold', 'underline', 'clear']],
            ['color', ['color']],
            ['para', ['ul', 'ol', 'paragraph']],
            ['table', ['table']],
            ['insert', ['link', 'picture', 'video']],
            ['view', ['fullscreen', 'codeview', 'help']]
        ]
    });
});
</script>
@endsection
