<?php

namespace Database\Seeders;

use App\Models\Facility;
use App\Models\Faq;
use App\Models\GalleryImage;
use App\Models\RoomType;
use App\Models\SeasonalRate;
use App\Models\Testimonial;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Starter rooms and website content. Safe to run on the live site: it only adds
 * what is missing, and every item can be edited or replaced in the admin.
 * Photos are linked sample images from Unsplash until the hotel uploads its own.
 */
class ContentSeeder extends Seeder
{
    public static function photo(string $id): string
    {
        return "https://images.unsplash.com/photo-{$id}?auto=format&fit=crop&w=1600&q=80";
    }

    public function run(): void
    {
        $this->rooms();
        $this->facilities();
        $this->gallery();
        $this->testimonials();
        $this->faqs();
        $this->seasons();
    }

    private function rooms(): void
    {
        $common = ['Free high-speed Wi-Fi', '24-hour power', 'Air conditioning', 'Smart TV with DStv', 'Work desk', 'Rain shower', 'Toiletries', 'Daily housekeeping'];

        $types = [
            [
                'name' => 'Standard Room', 'price' => 45000, 'max_adults' => 2, 'max_children' => 0, 'bed' => 'Queen bed', 'size_sqm' => 24,
                'tagline' => 'Smart, quiet comfort for the business traveller.',
                'description' => "A calm, well-designed room with a plush queen bed, blackout curtains and a work desk by the window. Everything you need for a restful night after a long day in Awka.\n\nIncludes complimentary breakfast for one guest.",
                'extra' => ['Breakfast for one'], 'rooms' => ['101', '102', '103', '104', '105', '106', '107', '108'], 'floor' => '1',
                'photos' => ['1631049307264-da0ec9d70304', '1595576508898-0ad5c879a061', '1505693416388-ac5ce068fe85'],
            ],
            [
                'name' => 'Deluxe Room', 'price' => 65000, 'max_adults' => 2, 'max_children' => 1, 'bed' => 'King bed', 'size_sqm' => 32,
                'tagline' => 'More space, a king bed and a view over the city.',
                'description' => "Our most popular room: a generous king bed, a lounge chair for reading, a minibar and a marble bathroom with a walk-in rain shower.\n\nBreakfast for two is included.",
                'extra' => ['Breakfast for two', 'Minibar', 'City view'], 'rooms' => ['201', '202', '203', '204', '205', '206'], 'floor' => '2',
                'photos' => ['1611892440504-42a792e24d32', '1590490360182-c33d57733427', '1584622650111-993a426fbf0a'],
            ],
            [
                'name' => 'Executive Room', 'price' => 90000, 'max_adults' => 2, 'max_children' => 1, 'bed' => 'King bed', 'size_sqm' => 38,
                'tagline' => 'Work and unwind in style, with lounge access.',
                'description' => "Designed for executives who need to work and rest well. A larger desk with an ergonomic chair, a Nespresso machine, a sofa and access to the executive lounge with evening drinks.\n\nBreakfast for two and late check-out (on request) are included.",
                'extra' => ['Breakfast for two', 'Executive lounge access', 'Coffee machine', 'Late check-out on request'], 'rooms' => ['301', '302', '303', '304'], 'floor' => '3',
                'photos' => ['1582719478250-c89cae4dc85b', '1618773928121-c32242e63f39', '1576354302919-96748cb8299e'],
            ],
            [
                'name' => 'Junior Suite', 'price' => 120000, 'max_adults' => 2, 'max_children' => 2, 'bed' => 'King bed + sofa bed', 'size_sqm' => 48,
                'tagline' => 'A separate lounge area, perfect for small families.',
                'description' => "An open-plan suite with a king bed, a separate sitting area with a sofa bed for children, a dining table and a deep soaking tub.\n\nBreakfast, lounge access and airport-style welcome drinks are included.",
                'extra' => ['Breakfast included', 'Executive lounge access', 'Bathtub', 'Sofa bed'], 'rooms' => ['401', '402', '403'], 'floor' => '4',
                'photos' => ['1596394516093-501ba68a0ba6', '1540518614846-7eded433c457', '1584132967334-10e028bd69f7'],
            ],
            [
                'name' => 'Royal Suite', 'price' => 180000, 'max_adults' => 3, 'max_children' => 2, 'bed' => 'Super king bed', 'size_sqm' => 65,
                'tagline' => 'A private living room, dining space and a balcony.',
                'description' => "A true home away from home: a separate living room with a 65-inch TV, a dining area for four, a dressing room, a balcony overlooking the pool and a spa-style bathroom.\n\nIncludes breakfast in your suite, lounge access and a welcome fruit platter.",
                'extra' => ['In-suite breakfast', 'Private balcony', 'Separate living room', 'Pool view', 'Bathtub'], 'rooms' => ['501', '502'], 'floor' => '5',
                'photos' => ['1578683010236-d716f9a3f461', '1600011689032-8b628b8a8747', '1587985064135-0366536eab42'],
            ],
            [
                'name' => 'Presidential Suite', 'price' => 350000, 'max_adults' => 4, 'max_children' => 2, 'bed' => 'Super king bed + twin room', 'size_sqm' => 120,
                'tagline' => 'Our finest suite, with a butler and private lounge.',
                'description' => "The crown of Muzzyworld: two bedrooms, a grand living and dining room, a private study, a kitchenette and a wrap-around terrace.\n\nA dedicated butler, airport-style VIP welcome, in-suite breakfast and evening canapés are all included.",
                'extra' => ['Dedicated butler', 'Two bedrooms', 'Private terrace', 'Kitchenette', 'In-suite dining', 'Bathtub'], 'rooms' => ['601'], 'floor' => '6',
                'photos' => ['1566073771259-6a8506099945', '1564501049412-61c2a3083791', '1563911302283-d2bc129e7570'],
            ],
        ];

        foreach ($types as $order => $type) {
            if (RoomType::query()->where('slug', Str::slug($type['name']))->exists()) {
                continue;
            }

            $roomType = RoomType::query()->create([
                'name' => $type['name'],
                'slug' => Str::slug($type['name']),
                'tagline' => $type['tagline'],
                'description' => $type['description'],
                'price' => $type['price'],
                'max_adults' => $type['max_adults'],
                'max_children' => $type['max_children'],
                'bed' => $type['bed'],
                'size_sqm' => $type['size_sqm'],
                'amenities' => [...$type['extra'], ...$common],
                'sort_order' => $order,
            ]);

            foreach ($type['photos'] as $i => $photo) {
                $roomType->photos()->create(['path' => self::photo($photo), 'sort_order' => $i]);
            }

            foreach ($type['rooms'] as $number) {
                $roomType->rooms()->create(['number' => $number, 'floor' => $type['floor']]);
            }
        }
    }

    private function facilities(): void
    {
        $facilities = [
            ['The Silver Spoon Restaurant', 'cake', 'Native Anambra dishes, continental plates and a generous breakfast buffet.', '6:30am – 11:00pm daily', '1414235077428-338989a2e8c0',
                'Our chefs cook ofe onugbu, nsala, abacha and fresh grills alongside pastas, steaks and seafood. Room service runs around the clock.'],
            ['Crimson Lounge & Bar', 'beaker', 'Signature cocktails, fine wines, cold drinks and live music on Fridays.', '12:00pm – 1:00am', '1514933651103-005eec06c04b',
                'Relax on leather sofas with a cocktail, watch the match on the big screen or enjoy our live band every Friday night.'],
            ['Swimming Pool', 'sun', 'A sparkling outdoor pool with loungers, cabanas and a poolside snack bar.', '7:00am – 8:00pm', '1571896349842-33c89424de2d',
                'Free for hotel guests, with fresh towels, a lifeguard on duty and day passes available for visitors.'],
            ['Fitness Centre', 'bolt', 'Modern cardio and weight equipment, open early so you can train before work.', '5:30am – 10:00pm', '1534438327276-14e5300c3a48',
                'Treadmills, bikes, free weights and resistance machines in an air-conditioned studio. Personal trainers available on request.'],
            ['The Grand Hall', 'building-library', 'A 500-seat hall for weddings, conferences, launches and celebrations.', 'By appointment', '1519167758481-83f550bb49b3',
                'Flexible layouts from theatre to banquet, a stage with lighting, a PA system, projector screens, backup power, a bridal suite and in-house catering.'],
            ['Secure Parking & 24/7 Power', 'shield-check', 'Gated parking with CCTV, round-the-clock security and uninterrupted power.', 'Always on', '1542314831-068cd1dbfeeb',
                'Your car is safe in our gated car park, and our generators and inverters keep the lights and air conditioning on all day and night.'],
        ];

        foreach ($facilities as $order => [$name, $icon, $summary, $hours, $photo, $description]) {
            Facility::query()->firstOrCreate(['slug' => Str::slug($name)], [
                'name' => $name, 'icon' => $icon, 'summary' => $summary, 'description' => $description,
                'hours' => $hours, 'image_path' => self::photo($photo), 'sort_order' => $order,
            ]);
        }
    }

    private function gallery(): void
    {
        if (GalleryImage::query()->exists()) {
            return;
        }

        $images = [
            ['1551882547-ff40c63fe5fa', 'The hotel at dusk', 'Hotel'],
            ['1566073771259-6a8506099945', 'Pool terrace', 'Pool & gym'],
            ['1611892440504-42a792e24d32', 'Deluxe Room', 'Rooms'],
            ['1517248135467-4c7edcad34c4', 'The Silver Spoon', 'Dining'],
            ['1464366400600-7168b8af9bc3', 'Wedding reception in the Grand Hall', 'Events'],
            ['1564501049412-61c2a3083791', 'Reception and lobby', 'Hotel'],
            ['1578683010236-d716f9a3f461', 'Royal Suite living room', 'Rooms'],
            ['1559599101-f09722fb4948', 'Cocktails at the Crimson Lounge', 'Dining'],
            ['1520250497591-112f2f40a3f4', 'Poolside cabanas', 'Pool & gym'],
            ['1505236858219-8359eb29e329', 'Conference set-up', 'Events'],
            ['1540497077202-7c8a3999166f', 'Fitness centre', 'Pool & gym'],
            ['1555396273-367ea4eb4db5', 'Dinner service', 'Dining'],
        ];

        foreach ($images as $order => [$photo, $caption, $category]) {
            GalleryImage::query()->create(['path' => self::photo($photo), 'caption' => $caption, 'category' => $category, 'sort_order' => $order]);
        }
    }

    private function testimonials(): void
    {
        if (Testimonial::query()->exists()) {
            return;
        }

        $testimonials = [
            ['Chiamaka Okafor', 'Onitsha', 'We held our wedding reception in the Grand Hall and our guests are still talking about it. The team handled everything, and the bridal suite was beautiful.'],
            ['Engr. Tunde Adeyemi', 'Lagos', "I stay here every time I have meetings at the Government House. Fast Wi-Fi, constant light and the best nsala soup I've had outside my mother's kitchen."],
            ['Dr. Ngozi Eze', 'Abuja', 'Spotless rooms, very polite staff and a quiet night. The Executive Room was worth every naira. I will be back for the convocation.'],
            ['Emeka & Ada Nwosu', 'Enugu', 'A lovely weekend away. The pool, the cocktails at the lounge and breakfast in the Royal Suite made our anniversary unforgettable.'],
            ['Kelechi Obi', 'Port Harcourt', 'Booking online was simple and they confirmed within an hour. Check-in took two minutes. Highly recommended.'],
        ];

        foreach ($testimonials as $order => [$name, $location, $quote]) {
            Testimonial::query()->create(['name' => $name, 'location' => $location, 'quote' => $quote, 'rating' => 5, 'sort_order' => $order]);
        }
    }

    private function faqs(): void
    {
        if (Faq::query()->exists()) {
            return;
        }

        $faqs = [
            ['What time are check-in and check-out?', 'Check-in is from 2:00pm and check-out is by 12:00 noon. Early check-in and late check-out can be arranged when rooms are free; just ask when you book.'],
            ['How do I pay for my booking?', 'You request your booking online and we confirm it by email. Payment is made at the hotel on arrival by card, bank transfer or cash. For large group or event bookings we may ask for a deposit.'],
            ['Is breakfast included?', 'Yes. Every room includes breakfast at The Silver Spoon restaurant (for one guest in the Standard Room, and for two guests in all other rooms).'],
            ['Do you have constant electricity?', 'Yes. We run on a mix of grid power, generators and inverters, so your room has light and air conditioning 24 hours a day.'],
            ['Can I cancel or change my booking?', 'You can cancel online any time before arrival from "Manage my booking" using your booking reference and email. To change dates, call or email us and we will help.'],
            ['Can non-guests use the pool, gym or restaurant?', 'The restaurant and bar are open to everyone. Day passes for the pool and gym are available at reception.'],
            ['Is there parking?', 'Yes, free secure parking with CCTV and 24-hour security for all guests and event visitors.'],
        ];

        foreach ($faqs as $order => [$question, $answer]) {
            Faq::query()->create(['question' => $question, 'answer' => $answer, 'sort_order' => $order]);
        }
    }

    private function seasons(): void
    {
        if (SeasonalRate::query()->exists()) {
            return;
        }

        $year = now()->month === 1 ? now()->year - 1 : now()->year;

        SeasonalRate::query()->create(['name' => 'Christmas & New Year', 'starts_on' => "{$year}-12-15", 'ends_on' => ($year + 1).'-01-05', 'percent' => 20]);
        SeasonalRate::query()->create(['name' => 'Easter weekend', 'starts_on' => ($year + 1).'-04-02', 'ends_on' => ($year + 1).'-04-06', 'percent' => 10]);
    }
}
