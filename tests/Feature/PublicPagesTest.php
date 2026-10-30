<?php

use App\Models\RoomType;
use Database\Seeders\ContentSeeder;

beforeEach(function () {
    $this->seed(ContentSeeder::class);
});

it('shows the public pages', function (string $route) {
    $this->get(route($route))->assertOk()->assertSee('Muzzy World', false);
})->with(['home', 'rooms.index', 'facilities', 'gallery', 'events', 'contact', 'booking.manage', 'privacy']);

it('shows the home page sections and hotel structured data', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertSee('Deluxe Room')
        ->assertSee('Bar &amp; Nightclub', false)
        ->assertSee('Questions guests ask')
        ->assertSee('"@type":"Hotel"', false)
        ->assertSee('data-map', false);
});

it('shows a room with its price, amenities and booking form', function () {
    $room = RoomType::query()->where('slug', 'deluxe-room')->firstOrFail();

    $this->get(route('rooms.show', $room))
        ->assertOk()
        ->assertSee('₦65,000')
        ->assertSee('Minibar')
        ->assertSee('No payment now')
        ->assertSeeLivewire('booking-form');
});

it('hides inactive room types', function () {
    $room = RoomType::query()->firstOrFail();
    $room->update(['is_active' => false]);

    $this->get(route('rooms.show', $room))->assertNotFound();
    $this->get(route('rooms.index'))->assertDontSee($room->name);
});

it('shows prices for the chosen dates on the rooms page', function () {
    $checkIn = today()->addDays(10)->toDateString();
    $checkOut = today()->addDays(12)->toDateString();

    $this->get(route('rooms.index', ['check_in' => $checkIn, 'check_out' => $checkOut, 'adults' => 2]))
        ->assertOk()
        ->assertSee('2 nights')
        ->assertSee('₦130,000');
});

it('only lists rooms that fit the number of guests', function () {
    $this->get(route('rooms.index', ['check_in' => today()->addDay()->toDateString(), 'check_out' => today()->addDays(2)->toDateString(), 'adults' => 4]))
        ->assertOk()
        ->assertSee('Presidential Suite')
        ->assertDontSee('Standard Room');
});

it('ignores past dates in the search', function () {
    $this->get(route('rooms.index', ['check_in' => today()->subDays(3)->toDateString(), 'check_out' => today()->toDateString()]))
        ->assertOk()
        ->assertSee('Please choose a check-in date from today');
});

it('serves a sitemap and robots.txt', function () {
    $this->get(route('sitemap'))->assertOk()->assertHeader('Content-Type', 'application/xml')->assertSee(route('rooms.show', 'royal-suite'));
    $this->get(route('robots'))->assertOk()->assertSee('Disallow: /admin')->assertSee(route('sitemap'));
});

it('shows a branded 404 page', function () {
    $this->get('/this-page-does-not-exist')->assertNotFound()->assertSee("This room doesn't exist", false);
});

it('does not let visitors register', function () {
    expect(Route::has('register'))->toBeFalse();
});
