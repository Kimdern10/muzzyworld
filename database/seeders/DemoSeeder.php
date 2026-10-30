<?php

namespace Database\Seeders;

use App\Enums\BookingStatus;
use App\Enums\StaffRole;
use App\Models\Booking;
use App\Models\Enquiry;
use App\Models\RoomType;
use App\Models\User;
use App\Services\Availability;
use App\Services\RoomPricing;
use Illuminate\Database\Seeder;

/**
 * Demo staff logins (admin@muzzyworld.test = manager, reception@muzzyworld.test = receptionist,
 * both with the password "password") plus realistic bookings
 * around today and a few enquiries, so the admin has something to show.
 */
class DemoSeeder extends Seeder
{
    public function run(Availability $availability, RoomPricing $pricing): void
    {
        foreach ([['admin@muzzyworld.test', 'Hotel Manager', StaffRole::Manager], ['reception@muzzyworld.test', 'Front Desk', StaffRole::Receptionist]] as [$email, $name, $role]) {
            User::query()->firstOrNew(['email' => $email])->forceFill([
                'name' => $name,
                'password' => 'password',
                'is_admin' => true,
                'role' => $role,
                'email_verified_at' => now(),
            ])->save();
        }

        if (Booking::query()->exists()) {
            return;
        }

        $guests = [
            ['Chinedu Okeke', 'chinedu.okeke@example.com', '08031234567'],
            ['Amaka Nwankwo', 'amaka.nwankwo@example.com', '08062345678'],
            ['Ifeanyi Obi', 'ifeanyi.obi@example.com', '07033456789'],
            ['Funke Adebayo', 'funke.adebayo@example.com', '08124567890'],
            ['Obinna Eze', 'obinna.eze@example.com', '09015678901'],
            ['Halima Musa', 'halima.musa@example.com', '08036789012'],
            ['Uche Onyeka', 'uche.onyeka@example.com', '08167890123'],
            ['Grace Ugwu', 'grace.ugwu@example.com', '07058901234'],
            ['Tobenna Ibe', 'tobenna.ibe@example.com', '08099012345'],
            ['Adaeze Okonkwo', 'adaeze.okonkwo@example.com', '08140123456'],
            ['Samuel Nnaji', 'samuel.nnaji@example.com', '08023344556'],
            ['Blessing Chukwu', 'blessing.chukwu@example.com', '09066778899'],
        ];

        // [room type slug, days from today, nights, status]
        $plan = [
            ['deluxe-room', -6, 2, BookingStatus::CheckedOut],
            ['standard-room', -3, 3, BookingStatus::CheckedOut],
            ['executive-room', -2, 4, BookingStatus::CheckedIn],
            ['royal-suite', -1, 3, BookingStatus::CheckedIn],
            ['standard-room', 0, 2, BookingStatus::Confirmed],
            ['deluxe-room', 0, 1, BookingStatus::Confirmed],
            ['junior-suite', 1, 3, BookingStatus::Confirmed],
            ['deluxe-room', 2, 2, BookingStatus::Pending],
            ['presidential-suite', 4, 2, BookingStatus::Pending],
            ['standard-room', 5, 1, BookingStatus::Cancelled],
            ['executive-room', 7, 3, BookingStatus::Pending],
            ['deluxe-room', 10, 4, BookingStatus::Confirmed],
        ];

        foreach ($plan as $i => [$slug, $offset, $nights, $status]) {
            $roomType = RoomType::query()->where('slug', $slug)->firstOrFail();
            $checkIn = today()->addDays($offset);
            $checkOut = $checkIn->copy()->addDays($nights);
            $room = $availability->freeRooms($roomType, $checkIn, $checkOut)->first();
            [$name, $email, $phone] = $guests[$i];

            Booking::query()->create([
                'reference' => Booking::newReference(),
                'room_type_id' => $roomType->id,
                'room_id' => $room?->id,
                'status' => $status,
                'check_in' => $checkIn,
                'check_out' => $checkOut,
                'nights' => $nights,
                'adults' => 2,
                'children' => $i % 4 === 0 ? 1 : 0,
                'total' => $pricing->quote($roomType, $checkIn, $checkOut)['total'],
                'guest_name' => $name,
                'email' => $email,
                'phone' => $phone,
                'arrival_time' => '3:00pm',
                'special_requests' => $i % 3 === 0 ? 'A quiet room away from the lift, please.' : null,
                'confirmed_at' => $status !== BookingStatus::Pending ? $checkIn->copy()->subDays(3) : null,
                'checked_in_at' => in_array($status, [BookingStatus::CheckedIn, BookingStatus::CheckedOut], true) ? $checkIn->copy()->setTime(14, 30) : null,
                'checked_out_at' => $status === BookingStatus::CheckedOut ? $checkOut->copy()->setTime(11, 0) : null,
                'cancelled_at' => $status === BookingStatus::Cancelled ? now()->subDay() : null,
            ]);
        }

        Enquiry::query()->create([
            'type' => 'event', 'name' => 'Nkechi Agu', 'email' => 'nkechi.agu@example.com', 'phone' => '08035551234',
            'event_type' => 'Wedding reception', 'event_date' => today()->addMonths(2), 'guests' => 350,
            'message' => 'We are planning our wedding reception and would like a quote for the Grand Hall with catering for about 350 guests.',
        ]);
        Enquiry::query()->create([
            'type' => 'event', 'name' => 'Anambra Tech Hub', 'email' => 'events@example.com', 'phone' => '08098887766',
            'event_type' => 'Conference / seminar', 'event_date' => today()->addWeeks(5), 'guests' => 120,
            'message' => 'Two-day conference, theatre style, with projector, lunch and tea breaks. Do you have a corporate rate for 20 rooms?',
        ]);
        Enquiry::query()->create([
            'type' => 'contact', 'name' => 'Paul Okafor', 'email' => 'paul.okafor@example.com', 'subject' => 'Airport transfer',
            'message' => 'Hello, can you arrange a car from Asaba airport for my arrival next Friday?', 'read_at' => now(),
        ]);
    }
}
