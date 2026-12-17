<?php

namespace App\Http\Controllers;

use App\Models\DiscountClosedDate;
use App\Models\DiscountPeriod;
use App\Models\HotelAmenityOption;
use App\Models\Room;
use App\Models\roomImage;
use App\Models\RoomType;
use App\Support\DiscountStayAvailability;
use App\Support\FrontendPageCache;
use App\Support\RoomDiscountPromotion;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\File\File;

class RoomsController extends Controller
{
    public function roomType()
    {
        $rooms = RoomType::latest()->get();

        return view('admin.rooms', ['rooms' => $rooms]);
    }

    public function roomTypeCreate(Request $request)
    {

        $room = RoomType::firstOrCreate(
            [
                'name' => $request->input('name'),
                'description' => $request->input('description'),
            ]
        );

        return redirect('roomCrud')->with('success', 'New Room has been added successfuly');
    }

    public function amenityCreate(Request $request)
    {
        $request->validate(['name' => 'required|string|max:255']);

        HotelAmenityOption::firstOrCreate(
            ['label' => $request->input('name')],
            ['sort_order' => ((int) HotelAmenityOption::max('sort_order')) + 1]
        );

        return redirect()->route('getRooms')->with('success', 'Amenity option added.');
    }

    public function index(Request $request)
    {
        $rooms = Room::with('amenityOptions')->get();
        $amenityOptions = HotelAmenityOption::orderBy('sort_order')->orderBy('label')->get();
        $accommodationTypes = [Room::TYPE_ROOM, Room::TYPE_APARTMENT];

        $month = self::calendarMonth($request->query('month'));
        $monthEnd = $month->copy()->endOfMonth();
        $closedDates = DiscountClosedDate::query()
            ->whereBetween('closed_on', [$month->toDateString(), $monthEnd->toDateString()])
            ->pluck('closed_on')
            ->map(fn ($date) => Carbon::parse($date)->toDateString())
            ->all();
        $occupancyByNight = DiscountStayAvailability::occupancyByNight($month, $monthEnd);
        $discountPeriods = RoomDiscountPromotion::allPeriods();
        $pricedWithDiscount = $rooms->first(fn (Room $room) => $room->hasActiveDiscount());
        $latestPeriod = $discountPeriods->last();

        return view('admin.rooms', [
            'rooms' => $rooms,
            'amenityOptions' => $amenityOptions,
            'accommodationTypes' => $accommodationTypes,
            'discountCalendarMonth' => $month,
            'discountClosedDates' => $closedDates,
            'discountOccupancyByNight' => $occupancyByNight,
            'discountWindow' => RoomDiscountPromotion::window(),
            'discountPeriods' => $discountPeriods,
            'bulkDiscountType' => $latestPeriod?->discount_type ?? $pricedWithDiscount?->discount_type ?? 'percent',
            'bulkDiscountValue' => $latestPeriod?->discount_value ?? $pricedWithDiscount?->discount_value,
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate(
            $this->roomRules($request),
            $this->roomMessages()
        );

        $path = $request->file('image')->store('public/images/rooms');
        $fileName = basename($path);

        $roomName = trim($validated['roomName']);
        $slug = $this->uniqueRoomSlug(Str::slug($roomName));

        $discountEnabled = $request->boolean('discount_enabled');
        $room = Room::create([
            'slug' => $slug,
            'roomName' => $roomName,
            'accommodation_type' => $validated['accommodation_type'],
            'price' => $validated['price'] ?? null,
            'price_rwf' => $validated['price_rwf'] ?? null,
            'discount_enabled' => $discountEnabled,
            'discount_type' => $discountEnabled ? ($validated['discount_type'] ?? null) : null,
            'discount_value' => $discountEnabled ? ($validated['discount_value'] ?? null) : null,
            'size' => $validated['size'] ?? null,
            'maxAdults' => $validated['maxAdults'] ?? null,
            'maxChildren' => $validated['maxChildren'] ?? null,
            'max_guests' => (int) $validated['max_guests'],
            'description' => $validated['description'] ?? '',
            'image' => $fileName,
        ]);

        $room->amenityOptions()->sync($request->input('amenity_options', []));

        return redirect('getRooms')->with('success', 'New Room has been added successfuly');
    }

    public function edit($id)
    {
        $room = Room::with('amenityOptions')->findOrFail($id);
        $amenityOptions = HotelAmenityOption::orderBy('sort_order')->orderBy('label')->get();

        return view('admin.roomUpdate', [
            'room' => $room,
            'amenityOptions' => $amenityOptions,
            'accommodationTypes' => [Room::TYPE_ROOM, Room::TYPE_APARTMENT],
        ]);
    }

    public function update(Request $request, $id)
    {
        $room = Room::findOrFail($id);

        $validated = $request->validate(
            $this->roomRules($request, $room),
            $this->roomMessages()
        );

        if ($request->hasFile('image')) {
            $path = $request->file('image')->store('public/images/rooms');
            $fileName = basename($path);

            if (! empty($room->image)) {
                Storage::delete('public/images/rooms/'.$room->image);
            }

            $room->image = $fileName;
        }

        $roomName = trim($validated['roomName']);
        if ($roomName !== $room->roomName) {
            $room->slug = $this->uniqueRoomSlug(Str::slug($roomName), $room->id);
        }
        $room->roomName = $roomName;
        $room->accommodation_type = $validated['accommodation_type'];
        $room->price = $validated['price'] ?? null;
        $room->price_rwf = $validated['price_rwf'] ?? null;
        $discountEnabled = $request->boolean('discount_enabled');
        $room->discount_enabled = $discountEnabled;
        $room->discount_type = $discountEnabled ? ($validated['discount_type'] ?? null) : null;
        $room->discount_value = $discountEnabled ? ($validated['discount_value'] ?? null) : null;
        $room->size = $validated['size'] ?? null;
        $room->maxAdults = $validated['maxAdults'] ?? null;
        $room->maxChildren = $validated['maxChildren'] ?? null;
        $room->max_guests = (int) $validated['max_guests'];
        $room->description = $validated['description'] ?? '';

        $room->save();

        $room->amenityOptions()->sync($request->input('amenity_options', []));

        return redirect('getRooms')->with('success', 'Room has been updated successfuly');
    }

    public function bulkDiscount(Request $request)
    {
        $validated = $request->validate([
            'action' => ['required', 'in:apply,remove'],
            'bulk_discount_type' => ['required_if:action,apply', 'nullable', 'in:'.Room::DISCOUNT_PERCENT.','.Room::DISCOUNT_FIXED],
            'bulk_discount_value' => ['required_if:action,apply', 'nullable', 'numeric', 'min:0.01'],
            'discount_from' => ['nullable', 'date', 'required_with:discount_to'],
            'discount_to' => ['nullable', 'date', 'after_or_equal:discount_from', 'required_with:discount_from'],
        ]);

        if ($validated['action'] === 'remove') {
            $updated = Room::query()->where('discount_enabled', true)->update([
                'discount_enabled' => false,
                'discount_type' => null,
                'discount_value' => null,
            ]);
            RoomDiscountPromotion::clearWindow();
            DiscountClosedDate::query()->delete();
            FrontendPageCache::forgetHomePage();

            return back()->with('success', "Discount removed from {$updated} room(s).");
        }

        $type = $validated['bulk_discount_type'];
        $value = (float) $validated['bulk_discount_value'];
        if ($type === Room::DISCOUNT_PERCENT && $value > 100) {
            return back()->withErrors(['bulk_discount_value' => 'Percentage discount cannot exceed 100%.'])->withInput();
        }

        $pricedRooms = Room::query()->whereNotNull('price')->where('price', '>', 0);
        $pricedCount = (clone $pricedRooms)->count();
        if ($pricedCount === 0) {
            return back()->withErrors(['bulk_discount_value' => 'Add a USD price to at least one room before applying a discount.'])->withInput();
        }

        if ($type === Room::DISCOUNT_FIXED && (clone $pricedRooms)->where('price', '<=', $value)->exists()) {
            return back()->withErrors([
                'bulk_discount_value' => 'The fixed discount must be lower than every priced room. Change the amount or override cheaper rooms individually.',
            ])->withInput();
        }

        $from = $validated['discount_from'] ?? null;
        $to = $validated['discount_to'] ?? null;
        $periodMessage = '';
        $keepRoomRates = false;
        if ($from && $to) {
            $saved = RoomDiscountPromotion::addPeriod($from, $to, $type, $value);
            if (! $saved['ok']) {
                return back()->withErrors(['discount_from' => $saved['message']])->withInput();
            }
            DiscountStayAvailability::openDates(DiscountStayAvailability::dateRange($from, $to));
            $periodMessage = ' '.$saved['message'];
            $keepRoomRates = DiscountPeriod::query()->count() > 1;
        } else {
            RoomDiscountPromotion::clearWindow();
        }

        $updated = 0;
        if (! $keepRoomRates) {
            $updated = Room::query()->whereNotNull('price')->where('price', '>', 0)->update([
                'discount_enabled' => true,
                'discount_type' => $type,
                'discount_value' => $value,
            ]);
        }
        FrontendPageCache::forgetHomePage();

        $skipped = Room::query()->whereNull('price')->orWhere('price', '<=', 0)->count();
        if ($from && $to && DiscountPeriod::query()->count() > 1 && $updated === 0) {
            $message = 'Discount period saved. Existing discounts for other dates were kept.';
        } else {
            $message = "Discount applied to {$updated} priced room(s).";
        }
        $message .= $periodMessage;
        if ($from && $to && DiscountPeriod::query()->count() === 1) {
            $message .= ' You can add another discount for different dates, such as next April or next summer, without removing this one.';
        }
        if ($skipped > 0 && $updated > 0) {
            $message .= " {$skipped} room(s) without a USD price were skipped.";
        }

        return back()->with('success', $message);
    }

    public function destroyDiscountPeriod(DiscountPeriod $period)
    {
        $period->delete();
        RoomDiscountPromotion::forget();
        if (! DiscountPeriod::query()->exists()) {
            Room::query()->where('discount_enabled', true)->update([
                'discount_enabled' => false,
                'discount_type' => null,
                'discount_value' => null,
            ]);
            RoomDiscountPromotion::clearWindow();
        } else {
            RoomDiscountPromotion::mirrorEarliestPeriod();
        }
        FrontendPageCache::forgetHomePage();

        return back()->with('success', 'That discount period was removed. Any other periods are unchanged.');
    }

    public function discountNights(Request $request)
    {
        $validated = $request->validate([
            'action' => ['required', 'in:toggle,close_range,open_range'],
            'date' => ['required_if:action,toggle', 'nullable', 'date'],
            'range_from' => ['required_if:action,close_range,open_range', 'nullable', 'date'],
            'range_to' => ['required_if:action,close_range,open_range', 'nullable', 'date', 'after_or_equal:range_from'],
        ]);

        $monthQuery = $request->input('month');

        if ($validated['action'] === 'toggle') {
            if (! RoomDiscountPromotion::isNightInWindow($validated['date'])) {
                return redirect()->route('getRooms', array_filter(['month' => $monthQuery]))
                    ->with('error', 'That night is outside the saved discount dates. Add a discount period that includes it, or pick a night inside an existing period.');
            }
            DiscountStayAvailability::toggleNight($validated['date']);
            $closed = DiscountStayAvailability::isNightClosed($validated['date']);
            $label = Carbon::parse($validated['date'])->format('j M Y');
            $message = $closed
                ? "Discount closed on {$label} (full rate)."
                : "Discount opened on {$label}.";

            return redirect()->route('getRooms', array_filter(['month' => $monthQuery]))->with('success', $message);
        }

        $dates = DiscountStayAvailability::dateRange($validated['range_from'], $validated['range_to']);
        $dates = array_values(array_filter(
            $dates,
            fn (string $date) => RoomDiscountPromotion::isNightInWindow($date)
        ));
        if ($dates === []) {
            return back()->withErrors(['range_from' => 'Choose dates inside the promo period set above.'])->withInput();
        }

        if ($validated['action'] === 'close_range') {
            $updated = DiscountStayAvailability::closeDates($dates);
            $message = "Discount closed on {$updated} night(s).";
        } else {
            $updated = DiscountStayAvailability::openDates($dates);
            $message = "Discount reopened on {$updated} night(s).";
        }

        return redirect()->route('getRooms', array_filter(['month' => $monthQuery]))->with('success', $message);
    }

    private static function calendarMonth(?string $month): Carbon
    {
        try {
            $parsed = $month ? Carbon::parse($month.'-01') : now();
        } catch (\Throwable) {
            $parsed = now();
        }

        return $parsed->copy()->startOfMonth();
    }

    public function destroy($id)
    {
        $room = Room::findOrFail($id);

        // Delete the image file
        Storage::delete('public/images/rooms/'.$room->image);

        // Delete the post
        $room->delete();

        return redirect('getRooms')->with('success', 'Room has been deleted');

    }

    public function roomImages($pid)
    {
        $room = Room::find($pid);
        $images = DB::table('room_images')->where('room_id', $pid)->get();

        return view('admin.images.roomImages', ['room' => $room, 'images' => $images]);
    }

    public function savRoomImage(Request $request, $pid)
    {
        Room::findOrFail($pid);

        $request->validate([
            'image' => 'required|image|mimes:jpeg,jpg,png,gif,webp|max:10240',
        ], [
            'image.required' => 'Please select a gallery image to upload.',
            'image.image' => 'The gallery file must be an image.',
            'image.max' => 'The gallery image may not be larger than 10 MB.',
        ]);

        $path = $request->file('image')->store('public/images/rooms');
        $fileName = basename($path);

        $data = new roomImage;
        $data->room_id = $pid;
        $data->image = $fileName;
        $data->save();

        return redirect()->back()->with('success', 'Image has been saved successfuly');
    }

    public function destroyRoomImage($id)
    {
        $room = roomImage::findOrFail($id);

        // Delete the image file
        Storage::delete('public/images/rooms/'.$room->image);

        // Delete the post
        $room->delete();

        return redirect()->Back()->with('success', 'Image has been deleted');

    }

    public function roomTypeDelete($id)
    {
        $room = RoomType::findOrFail($id);

        // Delete the image file
        Storage::delete('public/images/rooms/'.$room->image);

        // Delete the post
        $room->delete();

        return redirect('roomType')->with('success', 'Room type has been deleted');

    }

    public function amenityDelete($id)
    {
        $amenity = HotelAmenityOption::findOrFail($id);
        $amenity->delete();

        return redirect()->route('getRooms')->with('success', 'Amenity option removed.');
    }

    /**
     * @return array<string, mixed>
     */
    private function roomRules(Request $request, ?Room $room = null): array
    {
        $needsImage = $room === null || empty($room->image);

        $discountOn = $request->boolean('discount_enabled');

        return [
            'image' => ($needsImage ? 'required' : 'nullable').'|image|mimes:jpeg,jpg,png,gif,webp|max:10240',
            'roomName' => 'required|string|max:255',
            'accommodation_type' => 'required|in:'.Room::TYPE_ROOM.','.Room::TYPE_APARTMENT,
            'price' => 'nullable|numeric|min:0',
            'price_rwf' => 'nullable|numeric|min:0',
            'discount_enabled' => 'sometimes|boolean',
            'discount_type' => [$discountOn ? 'required' : 'nullable', 'in:'.Room::DISCOUNT_PERCENT.','.Room::DISCOUNT_FIXED],
            'discount_value' => [
                $discountOn ? 'required' : 'nullable',
                'numeric',
                'min:0.01',
                function (string $attribute, mixed $value, \Closure $fail) use ($request): void {
                    if (! $request->boolean('discount_enabled')) {
                        return;
                    }
                    $type = $request->input('discount_type');
                    $amount = (float) $value;
                    if ($type === Room::DISCOUNT_PERCENT && $amount > 100) {
                        $fail('Percentage discount cannot exceed 100%.');
                    }
                    if ($type === Room::DISCOUNT_FIXED) {
                        $price = (float) $request->input('price', 0);
                        if ($price <= 0) {
                            $fail('Set a USD room price before applying a fixed discount.');
                        } elseif ($amount >= $price) {
                            $fail('Fixed discount must be less than the USD room price.');
                        }
                    }
                },
            ],
            'size' => 'nullable|string|max:64',
            'maxAdults' => 'nullable|integer|min:1|max:50',
            'maxChildren' => 'nullable|integer|min:0|max:50',
            'max_guests' => [
                'required', 'integer', 'min:1', 'max:50',
                function (string $attribute, mixed $value, \Closure $fail) use ($request): void {
                    $adults = (int) $request->input('maxAdults');
                    if ($adults > 0 && $adults > (int) $value) {
                        $fail('Max adults cannot be more than max guests.');
                    }
                },
            ],
            'description' => 'nullable|string',
            'amenity_options' => 'nullable|array',
            'amenity_options.*' => 'integer|exists:hotel_amenity_options,id',
        ];
    }

    /**
     * @return array<string, string>
     */
    private function roomMessages(): array
    {
        return [
            'image.required' => 'A cover image is required.',
            'image.image' => 'The cover file must be an image (JPEG, PNG, GIF, or WebP).',
            'image.mimes' => 'The cover image must be JPEG, PNG, GIF, or WebP.',
            'image.max' => 'The cover image may not be larger than 10 MB.',
            'roomName.required' => 'Please enter a room name.',
            'max_guests.required' => 'Enter the most guests (adults and children) this room can sleep.',
            'max_guests.integer' => 'Max guests must be a whole number.',
            'max_guests.min' => 'Max guests must be at least 1.',
            'maxAdults.integer' => 'Max adults must be a whole number.',
            'maxChildren.integer' => 'Max children must be a whole number.',
            'accommodation_type.required' => 'Please choose a listing type (room or apartment).',
            'accommodation_type.in' => 'Listing type must be room or apartment.',
        ];
    }

    private function uniqueRoomSlug(string $baseSlug, ?int $ignoreId = null): string
    {
        $slug = $baseSlug !== '' ? $baseSlug : 'room';
        $candidate = $slug;
        $suffix = 1;

        while (Room::query()
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->where('slug', $candidate)
            ->exists()) {
            $candidate = $slug.'-'.$suffix++;
        }

        return $candidate;
    }
}
