<?php

namespace App\Http\Controllers;

use App\Models\Facility;
use App\Models\Faq;
use App\Models\GalleryImage;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\Setting;
use App\Models\Testimonial;
use Database\Seeders\ContentSeeder;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\View\View;

class PageController extends Controller
{
    public function home(): View
    {
        $testimonials = Testimonial::query()->published()->get();

        return view('home', [
            'roomTypes' => RoomType::query()->active()->with('photos')->get(),
            'roomCount' => Room::query()->count(),
            'facilities' => Facility::query()->active()->get(),
            'gallery' => GalleryImage::query()->orderBy('sort_order')->take(8)->get(),
            'testimonials' => $testimonials,
            'faqs' => Faq::query()->published()->get(),
            'schema' => $this->hotelSchema($testimonials->count()),
        ]);
    }

    public function facilities(): View
    {
        return view('facilities', ['facilities' => Facility::query()->active()->get()]);
    }

    public function gallery(): View
    {
        $images = GalleryImage::query()->orderBy('sort_order')->orderBy('id')->get();

        return view('gallery', ['images' => $images, 'categories' => $images->pluck('category')->unique()->values()]);
    }

    public function events(): View
    {
        return view('events');
    }

    public function contact(): View
    {
        return view('contact');
    }

    public function privacy(): View
    {
        return view('privacy', ['policy' => Str::markdown(Setting::privacyPolicy(), ['html_input' => 'escape'])]);
    }

    public function sitemap(): Response
    {
        $urls = collect(['home', 'rooms.index', 'facilities', 'events', 'gallery', 'contact', 'booking.manage', 'privacy'])
            ->map(fn (string $route): string => route($route))
            ->merge(RoomType::query()->active()->get()->map(fn (RoomType $room): string => route('rooms.show', $room)));

        return response()->view('sitemap', ['urls' => $urls], 200, ['Content-Type' => 'application/xml']);
    }

    public function robots(): Response
    {
        $lines = ['User-agent: *', 'Disallow: /admin', 'Disallow: /booking/', 'Sitemap: '.route('sitemap')];

        return response(implode("\n", $lines)."\n", 200, ['Content-Type' => 'text/plain']);
    }

    /**
     * schema.org Hotel data so search engines can show the hotel's details.
     *
     * @return array<string, mixed>
     */
    private function hotelSchema(int $reviewCount): array
    {
        $s = Setting::values();
        $prices = RoomType::query()->active()->pluck('price');

        return array_filter([
            '@context' => 'https://schema.org',
            '@type' => 'Hotel',
            'name' => $s['hotel_name'],
            'description' => $s['seo_description'],
            'url' => route('home'),
            'telephone' => $s['phone'],
            'email' => $s['email'],
            'image' => ContentSeeder::photo('1551882547-ff40c63fe5fa'),
            'priceRange' => $prices->isNotEmpty() ? '₦'.number_format((int) $prices->min()).' – ₦'.number_format((int) $prices->max()) : null,
            'currenciesAccepted' => 'NGN',
            'checkinTime' => $s['check_in_time'],
            'checkoutTime' => $s['check_out_time'],
            'address' => [
                '@type' => 'PostalAddress',
                'streetAddress' => $s['street'],
                'addressLocality' => $s['city'],
                'addressRegion' => $s['state'],
                'addressCountry' => 'NG',
            ],
            'geo' => ['@type' => 'GeoCoordinates', 'latitude' => (float) $s['latitude'], 'longitude' => (float) $s['longitude']],
            'amenityFeature' => Facility::query()->active()->pluck('name')
                ->map(fn (string $name): array => ['@type' => 'LocationFeatureSpecification', 'name' => $name, 'value' => true])->all(),
            'aggregateRating' => $reviewCount > 0 ? ['@type' => 'AggregateRating', 'ratingValue' => '4.9', 'reviewCount' => $reviewCount] : null,
            'sameAs' => array_values(array_filter([$s['facebook_url'], $s['instagram_url'], $s['x_url'], $s['tiktok_url']])),
        ]);
    }
}
