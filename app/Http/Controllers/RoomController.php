<?php

namespace App\Http\Controllers;

use App\Models\RoomType;
use App\Services\Availability;
use App\Services\RoomPricing;
use App\Support\Stay;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RoomController extends Controller
{
    public function index(Request $request, Availability $availability, RoomPricing $pricing): View
    {
        $stay = Stay::fromRequest($request);
        $roomTypes = RoomType::query()->active()->with('photos')->get();

        if ($stay) {
            $roomTypes = $roomTypes->filter(fn (RoomType $room): bool => $room->max_adults >= $stay->adults && $room->capacity() >= $stay->guests())->values();
        }

        $stays = $stay ? $roomTypes->mapWithKeys(fn (RoomType $room): array => [$room->id => [
            'free' => $availability->freeCount($room, $stay->checkIn, $stay->checkOut),
            'total' => $pricing->quote($room, $stay->checkIn, $stay->checkOut)['total'],
            'nights' => $stay->nights(),
            'query' => $stay->query(),
        ]]) : collect();

        return view('rooms.index', [
            'roomTypes' => $roomTypes->sortByDesc(fn (RoomType $room): bool => ($stays[$room->id]['free'] ?? 1) > 0)->values(),
            'stay' => $stay,
            'stays' => $stays,
            'searched' => $request->filled('check_in'),
        ]);
    }

    public function show(Request $request, RoomType $roomType): View
    {
        abort_unless($roomType->is_active, 404);

        $roomType->load('photos');

        return view('rooms.show', [
            'room' => $roomType,
            'stay' => Stay::fromRequest($request),
            'others' => RoomType::query()->active()->with('photos')->whereKeyNot($roomType->id)->take(3)->get(),
        ]);
    }
}
