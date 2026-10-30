<?php

use App\Mail\NewEnquiry;
use App\Models\Enquiry;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Livewire;

beforeEach(fn () => Mail::fake());

it('saves a contact message and emails the hotel', function () {
    Livewire::test('enquiry-form', ['type' => 'contact'])
        ->set('name', 'Paul Okafor')
        ->set('email', 'paul@example.com')
        ->set('message', 'Can you arrange an airport pickup for me?')
        ->call('send')
        ->assertHasNoErrors()
        ->assertSet('sent', true);

    expect(Enquiry::query()->sole())->type->toBe('contact')->name->toBe('Paul Okafor');
    Mail::assertSent(NewEnquiry::class);
});

it('saves an event enquiry with its details', function () {
    Livewire::test('enquiry-form', ['type' => 'event'])
        ->set('name', 'Nkechi Agu')
        ->set('email', 'nkechi@example.com')
        ->set('phone', '08035551234')
        ->set('event_type', 'Wedding reception')
        ->set('event_date', today()->addMonth()->toDateString())
        ->set('guests', '350')
        ->set('message', 'Quote for the Grand Hall with catering please.')
        ->call('send')
        ->assertHasNoErrors();

    expect(Enquiry::query()->sole())->type->toBe('event')->guests->toBe(350)->event_type->toBe('Wedding reception');
});

it('requires the event details', function () {
    Livewire::test('enquiry-form', ['type' => 'event'])
        ->set('name', 'Nkechi')
        ->set('email', 'nkechi@example.com')
        ->set('message', 'Hello there, a quote please.')
        ->call('send')
        ->assertHasErrors(['phone', 'event_type']);
});

it('ignores spam bots that fill the hidden field', function () {
    Livewire::test('enquiry-form')
        ->set('name', 'Bot')
        ->set('email', 'bot@example.com')
        ->set('message', 'Buy cheap things now now now')
        ->set('website', 'spam')
        ->call('send')
        ->assertSet('sent', true);

    expect(Enquiry::query()->count())->toBe(0);
    Mail::assertNothingSent();
});

it('limits how many messages one visitor can send', function () {
    RateLimiter::clear('enquiry:127.0.0.1');

    foreach (range(1, 6) as $i) {
        $component = Livewire::test('enquiry-form')
            ->set('name', 'Visitor')
            ->set('email', 'visitor@example.com')
            ->set('message', "Message number {$i} for the hotel")
            ->call('send');
    }

    $component->assertHasErrors('message');
    expect(Enquiry::query()->count())->toBe(5);
});
