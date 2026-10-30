<?php

use App\Enums\BookingStatus;
use App\Mail\BookingStatusUpdated;
use App\Models\Booking;
use App\Models\Enquiry;
use App\Models\Facility;
use App\Models\Faq;
use App\Models\GalleryImage;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\SeasonalRate;
use App\Models\Setting;
use App\Models\Testimonial;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    $this->admin = User::factory()->create(['is_admin' => true]);
});

it('keeps guests and non-admin users out of the admin', function () {
    $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
    $this->actingAs(User::factory()->create())->get(route('admin.dashboard'))->assertForbidden();
});

it('shows every admin page with sample data', function (string $route) {
    $this->seed(DatabaseSeeder::class);

    $params = match ($route) {
        'admin.bookings.show' => Booking::query()->first(),
        'admin.room-types.edit' => RoomType::query()->first(),
        default => [],
    };

    $this->actingAs($this->admin)->get(route($route, $params))->assertOk();
})->with(['admin.dashboard', 'admin.bookings', 'admin.bookings.show', 'admin.calendar', 'admin.room-types', 'admin.room-types.edit', 'admin.rates', 'admin.facilities', 'admin.gallery', 'admin.testimonials', 'admin.faqs', 'admin.enquiries', 'admin.settings']);

it('confirms, checks in and checks out a booking', function () {
    Mail::fake();
    $booking = Booking::factory()->create(['check_in' => today(), 'check_out' => today()->addDays(2), 'nights' => 2]);
    $this->actingAs($this->admin);

    $page = Livewire::test('pages::admin.booking', ['booking' => $booking])->call('setStatus', 'confirmed');
    expect($booking->fresh()->status)->toBe(BookingStatus::Confirmed);
    Mail::assertSent(BookingStatusUpdated::class, fn ($mail) => count($mail->attachments()) === 1);

    $page->call('setStatus', 'checked_in')->call('setStatus', 'checked_out');
    expect($booking->fresh())->status->toBe(BookingStatus::CheckedOut)->checked_out_at->not->toBeNull();
});

it('refuses impossible status changes', function () {
    $booking = Booking::factory()->status(BookingStatus::CheckedOut)->create();

    $this->actingAs($this->admin);
    Livewire::test('pages::admin.booking', ['booking' => $booking])->call('setStatus', 'confirmed')->assertHasErrors('status');
    expect($booking->fresh()->status)->toBe(BookingStatus::CheckedOut);
});

it('cancels a booking and emails the guest', function () {
    Mail::fake();
    $booking = Booking::factory()->status(BookingStatus::Confirmed)->create();

    $this->actingAs($this->admin);
    Livewire::test('pages::admin.booking', ['booking' => $booking])->call('setStatus', 'cancelled');

    expect($booking->fresh()->status)->toBe(BookingStatus::Cancelled);
    Mail::assertSent(BookingStatusUpdated::class, fn ($mail) => $mail->attachments() === []);
});

it('moves a guest to another free room but not a taken one', function () {
    $booking = Booking::factory()->create();
    $free = Room::factory()->create(['room_type_id' => $booking->room_type_id]);
    $taken = Room::factory()->create(['room_type_id' => $booking->room_type_id]);
    Booking::factory()->for($taken)->between($booking->check_in->toDateString(), $booking->check_out->toDateString())->create();

    $this->actingAs($this->admin);
    Livewire::test('pages::admin.booking', ['booking' => $booking])->set('room_id', (string) $taken->id)->call('saveRoom')->assertHasErrors('room_id');
    Livewire::test('pages::admin.booking', ['booking' => $booking])->set('room_id', (string) $free->id)->call('saveRoom')->assertHasNoErrors();

    expect($booking->fresh()->room_id)->toBe($free->id);
});

it('creates and edits a room type with photos and rooms', function () {
    Storage::fake('public');
    $this->actingAs($this->admin);

    Livewire::test('pages::admin.room-types')->set('name', 'Family Suite')->set('price', '150000')->call('create');
    $type = RoomType::query()->where('name', 'Family Suite')->sole();

    Livewire::test('pages::admin.room-type', ['roomType' => $type])
        ->set('description', 'Two bedrooms for families.')
        ->set('amenities', "Free Wi-Fi\nBathtub\n")
        ->set('is_active', true)
        ->call('save')
        ->assertHasNoErrors()
        ->set('photos', [UploadedFile::fake()->image('room.jpg', 2000, 1400)])
        ->set('newRoomNumber', '701')
        ->call('addRoom');

    $type->refresh();
    expect($type->is_active)->toBeTrue()
        ->and($type->amenities)->toBe(['Free Wi-Fi', 'Bathtub'])
        ->and($type->rooms()->pluck('number')->all())->toBe(['701'])
        ->and($type->photos)->toHaveCount(1);
    Storage::disk('public')->assertExists($type->photos->first()->path);
});

it('manages seasonal prices', function () {
    $this->actingAs($this->admin);

    Livewire::test('pages::admin.rates')
        ->call('edit')
        ->set('name', 'Convocation week')
        ->set('starts_on', today()->addMonth()->toDateString())
        ->set('ends_on', today()->addMonth()->addDays(6)->toDateString())
        ->set('percent', '25')
        ->call('save')
        ->assertHasNoErrors();

    expect(SeasonalRate::query()->sole())->percent->toBe(25)->room_type_id->toBeNull();
});

it('manages facilities, gallery, testimonials and FAQs', function () {
    Storage::fake('public');
    $this->actingAs($this->admin);

    Livewire::test('pages::admin.facilities')->call('edit')->set('name', 'Spa')->set('summary', 'Massages and steam room.')->set('image', UploadedFile::fake()->image('spa.jpg'))->call('save')->assertHasNoErrors();
    Livewire::test('pages::admin.gallery')->set('uploads', [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.png')])->set('category', 'Events')->call('upload')->assertHasNoErrors();
    Livewire::test('pages::admin.testimonials')->call('edit')->set('name', 'Ada')->set('quote', 'Lovely stay!')->call('save')->assertHasNoErrors();
    Livewire::test('pages::admin.faqs')->call('edit')->set('question', 'Do you allow pets?')->set('answer', 'Sorry, no pets.')->call('save')->assertHasNoErrors();

    expect(Facility::query()->where('name', 'Spa')->exists())->toBeTrue()
        ->and(GalleryImage::query()->where('category', 'Events')->count())->toBe(2)
        ->and(Testimonial::query()->where('name', 'Ada')->exists())->toBeTrue()
        ->and(Faq::query()->where('question', 'Do you allow pets?')->exists())->toBeTrue();
});

it('marks enquiries as read when opened', function () {
    $enquiry = Enquiry::query()->create(['type' => 'contact', 'name' => 'Paul', 'email' => 'paul@example.com', 'message' => 'Hello there hotel']);

    $this->actingAs($this->admin);
    Livewire::test('pages::admin.enquiries')->call('open', $enquiry->id)->assertSee('Hello there hotel');

    expect($enquiry->fresh()->read_at)->not->toBeNull();
});

it('saves site settings and shows them on the website', function () {
    $this->actingAs($this->admin);

    Livewire::test('pages::admin.settings')
        ->set('values.phone', '+234 809 111 2222')
        ->set('values.hero_title', 'Welcome to the new Muzzy World')
        ->call('save')
        ->assertHasNoErrors();

    expect(Setting::get('phone'))->toBe('+234 809 111 2222');
    $this->get(route('home'))->assertSee('+234 809 111 2222')->assertSee('Welcome to the new Muzzy World');
});

it('shows the branded staff login page', function () {
    $this->get(route('login'))
        ->assertOk()
        ->assertSee('Welcome back')
        ->assertSee('Staff portal')
        ->assertSee('Manage my booking')
        ->assertDontSee('Sign up');
});

it('creates an admin login from the command line', function () {
    $this->artisan('app:create-admin', ['--name' => 'Manager', '--email' => 'Manager@MuzzyWorld.test', '--password' => 'a-strong-password'])->assertSuccessful();

    expect(User::query()->where('email', 'manager@muzzyworld.test')->sole()->is_admin)->toBeTrue();
});
