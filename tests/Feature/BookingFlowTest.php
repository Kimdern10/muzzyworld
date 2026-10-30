<?php

use App\Enums\BookingStatus;
use App\Mail\BookingRequested;
use App\Mail\BookingStatusUpdated;
use App\Mail\NewBookingAlert;
use App\Models\Booking;
use App\Models\Room;
use App\Models\RoomType;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;

beforeEach(function () {
    Mail::fake();
    $this->type = RoomType::factory()->create(['price' => 65000, 'max_adults' => 2, 'max_children' => 1]);
    $this->room = Room::factory()->for($this->type)->create(['number' => '201']);
    $this->stay = ['check_in' => today()->addDays(3)->toDateString(), 'check_out' => today()->addDays(5)->toDateString(), 'adults' => 2, 'children' => 0];
});

function fillGuest($component)
{
    return $component
        ->set('guest_name', 'Chinedu Okeke')
        ->set('email', 'Chinedu@Example.com')
        ->set('phone', '0803 123 4567')
        ->set('agree', true);
}

it('books a room, holds it and emails the guest and the hotel', function () {
    $component = fillGuest(Livewire::test('booking-form', ['roomType' => $this->type, 'stay' => $this->stay])->call('continue')->assertSet('step', 2))
        ->call('book')
        ->assertHasNoErrors();

    $booking = Booking::query()->sole();

    expect($booking->reference)->toStartWith('MZW-')
        ->and($booking->status)->toBe(BookingStatus::Pending)
        ->and($booking->room_id)->toBe($this->room->id)
        ->and($booking->total)->toBe(130000)
        ->and($booking->nights)->toBe(2)
        ->and($booking->email)->toBe('chinedu@example.com');

    $component->assertRedirect($booking->confirmationUrl());
    Mail::assertSent(BookingRequested::class, fn ($mail) => $mail->hasTo('chinedu@example.com'));
    Mail::assertSent(NewBookingAlert::class);
});

it('never gives the same room to two guests for the same nights', function () {
    fillGuest(Livewire::test('booking-form', ['roomType' => $this->type, 'stay' => $this->stay])->call('continue'))->call('book');

    Livewire::test('booking-form', ['roomType' => $this->type, 'stay' => $this->stay])
        ->call('continue')
        ->assertHasErrors('check_in')
        ->assertSet('step', 1);

    expect(Booking::query()->count())->toBe(1);
});

it('rejects past dates, too many guests and missing details', function () {
    Livewire::test('booking-form', ['roomType' => $this->type])
        ->set('check_in', today()->subDay()->toDateString())
        ->call('continue')
        ->assertHasErrors('check_in');

    Livewire::test('booking-form', ['roomType' => $this->type, 'stay' => $this->stay])
        ->set('adults', 3)
        ->call('continue')
        ->assertHasErrors('adults');

    Livewire::test('booking-form', ['roomType' => $this->type, 'stay' => $this->stay])
        ->call('continue')
        ->call('book')
        ->assertHasErrors(['guest_name', 'email', 'phone', 'agree']);
});

it('quietly drops bookings from spam bots', function () {
    fillGuest(Livewire::test('booking-form', ['roomType' => $this->type, 'stay' => $this->stay])->call('continue'))
        ->set('website', 'http://spam.example')
        ->call('book')
        ->assertRedirect(route('home'));

    expect(Booking::query()->count())->toBe(0);
});

it('shows the guest their booking only through a signed link', function () {
    $booking = Booking::factory()->for($this->room)->create();

    $this->get(route('booking.show', $booking))->assertForbidden();
    $this->get($booking->confirmationUrl())->assertOk()->assertSee($booking->reference)->assertSee('Awaiting confirmation');
});

it('downloads a PDF confirmation', function () {
    $booking = Booking::factory()->for($this->room)->create();

    $this->get($booking->pdfUrl())
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf')
        ->assertDownload("muzzy-world-booking-{$booking->reference}.pdf");
});

it('finds a booking by reference and email', function () {
    $booking = Booking::factory()->for($this->room)->create(['email' => 'ada@example.com']);

    Livewire::test('manage-booking')
        ->set('reference', strtolower(str_replace('MZW-', '', $booking->reference)))
        ->set('email', 'ADA@example.com')
        ->call('find')
        ->assertRedirect($booking->confirmationUrl());

    Livewire::test('manage-booking')
        ->set('reference', $booking->reference)
        ->set('email', 'someone-else@example.com')
        ->call('find')
        ->assertHasErrors('reference');
});

it('lets the guest cancel before arrival, freeing the room', function () {
    $booking = Booking::factory()->for($this->room)->status(BookingStatus::Confirmed)->create();

    $this->post(URL::signedRoute('booking.cancel', $booking))->assertRedirect($booking->confirmationUrl());

    expect($booking->fresh()->status)->toBe(BookingStatus::Cancelled);
    Mail::assertSent(BookingStatusUpdated::class);
    Mail::assertSent(NewBookingAlert::class, fn ($mail) => $mail->cancelledByGuest);
});

it('does not let the guest cancel without a signed link or after check-in', function () {
    $booking = Booking::factory()->for($this->room)->status(BookingStatus::CheckedIn)->create();

    $this->post(route('booking.cancel', $booking))->assertForbidden();
    $this->post(URL::signedRoute('booking.cancel', $booking))->assertSessionHas('error');

    expect($booking->fresh()->status)->toBe(BookingStatus::CheckedIn);
});
