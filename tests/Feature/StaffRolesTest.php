<?php

use App\Enums\BookingStatus;
use App\Enums\StaffRole;
use App\Models\Booking;
use App\Models\User;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;

function staff(StaffRole $role): User
{
    return User::factory()->create(['is_admin' => true, 'role' => $role]);
}

it('lets receptionists use the front desk pages', function (string $route) {
    $this->actingAs(staff(StaffRole::Receptionist))->get(route($route))->assertOk();
})->with(['admin.dashboard', 'admin.bookings', 'admin.calendar', 'admin.enquiries']);

it('keeps receptionists out of manager pages', function (string $route) {
    $this->actingAs(staff(StaffRole::Receptionist))->get(route($route))->assertForbidden();
})->with(['admin.room-types', 'admin.rates', 'admin.facilities', 'admin.gallery', 'admin.testimonials', 'admin.faqs', 'admin.settings', 'admin.staff']);

it('blocks receptionists from manager actions even through Livewire', function () {
    $this->actingAs(staff(StaffRole::Receptionist));

    foreach (['settings', 'staff', 'rates', 'room-types', 'facilities', 'gallery', 'testimonials', 'faqs'] as $page) {
        Livewire::test("pages::admin.{$page}")->assertForbidden();
    }
});

it('hides manager menu items from receptionists', function () {
    $this->actingAs(staff(StaffRole::Receptionist))->get(route('admin.dashboard'))
        ->assertSee('Bookings')
        ->assertDontSee('Seasonal prices')
        ->assertDontSee('Staff logins');

    $this->actingAs(staff(StaffRole::Manager))->get(route('admin.dashboard'))
        ->assertSee('Seasonal prices')
        ->assertSee('Staff logins');
});

it('treats admins without a role as managers', function () {
    $user = User::factory()->create(['is_admin' => true, 'role' => null]);

    expect($user->isManager())->toBeTrue()->and($user->staffRole())->toBe(StaffRole::Manager);
    $this->actingAs($user)->get(route('admin.settings'))->assertOk();
});

it('lets a receptionist confirm a booking and records who did it', function () {
    Mail::fake();
    $receptionist = staff(StaffRole::Receptionist);
    $booking = Booking::factory()->create();

    $this->actingAs($receptionist);
    Livewire::test('pages::admin.booking', ['booking' => $booking])
        ->call('setStatus', 'confirmed')
        ->assertSee("by {$receptionist->name}");

    expect($booking->fresh())
        ->status->toBe(BookingStatus::Confirmed)
        ->confirmed_by->toBe($receptionist->id);
});

it('lets a manager add, edit and remove staff logins', function () {
    $manager = staff(StaffRole::Manager);
    $this->actingAs($manager);

    Livewire::test('pages::admin.staff')
        ->call('edit')
        ->set('name', 'Ngozi Front Desk')
        ->set('email', 'Ngozi@MuzzyWorld.test')
        ->set('role', 'receptionist')
        ->set('password', 'a-strong-password')
        ->call('save')
        ->assertHasNoErrors();

    $ngozi = User::query()->where('email', 'ngozi@muzzyworld.test')->sole();
    expect($ngozi->is_admin)->toBeTrue()->and($ngozi->role)->toBe(StaffRole::Receptionist);

    Livewire::test('pages::admin.staff')->call('edit', $ngozi->id)->set('role', 'manager')->call('save')->assertHasNoErrors();
    expect($ngozi->fresh()->isManager())->toBeTrue();

    Livewire::test('pages::admin.staff')->call('remove', $ngozi->id);
    expect($ngozi->fresh()->is_admin)->toBeFalse();
    $this->actingAs($ngozi->fresh())->get(route('admin.dashboard'))->assertForbidden();
});

it('stops a manager demoting or removing themselves', function () {
    $manager = staff(StaffRole::Manager);
    $this->actingAs($manager);

    Livewire::test('pages::admin.staff')->call('edit', $manager->id)->set('role', 'receptionist')->call('save')->assertHasErrors('role');
    Livewire::test('pages::admin.staff')->call('remove', $manager->id);

    expect($manager->fresh())->is_admin->toBeTrue()->role->toBe(StaffRole::Manager);
});

it('creates a receptionist from the command line', function () {
    $this->artisan('app:create-admin', ['--name' => 'Desk', '--email' => 'desk@muzzyworld.test', '--password' => 'a-strong-password', '--role' => 'receptionist'])->assertSuccessful();

    expect(User::query()->where('email', 'desk@muzzyworld.test')->sole()->role)->toBe(StaffRole::Receptionist);

    $this->artisan('app:create-admin', ['--email' => 'x@muzzyworld.test', '--name' => 'X', '--password' => 'a-strong-password', '--role' => 'chef'])->assertFailed();
});

it('shows staff a shortcut to the admin on the public website', function () {
    Booking::factory()->create();

    $this->get(route('home'))->assertDontSee('Admin dashboard');
    $this->actingAs(User::factory()->create())->get(route('home'))->assertDontSee('Admin dashboard');

    $this->actingAs(staff(StaffRole::Receptionist))->get(route('home'))
        ->assertSee('Admin dashboard')
        ->assertSee('Receptionist')
        ->assertSee('1 booking waiting for confirmation');
});
