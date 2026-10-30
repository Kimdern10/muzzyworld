<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Once;

/**
 * Key/value store for the hotel's details and the editable text on the website.
 *
 * @property int $id
 * @property string $key
 * @property string|null $value
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['key', 'value'])]
class Setting extends Model
{
    /**
     * Values used until the hotel saves its own.
     *
     * @var array<string, string>
     */
    public const array DEFAULTS = [
        // Hotel details
        'hotel_name' => 'Muzzy World',
        'tagline' => 'Hotel, leisure, entertainment and fitness at the Eke-Nibo junction, Nibo.',
        'phone' => '+234 803 000 0000',
        'whatsapp' => '2348030000000',
        'email' => 'reservations@muzzyworld.com',
        'notification_email' => 'reservations@muzzyworld.com',
        'street' => 'Near Eke-Nibo junction, Mbaukwu Road',
        'city' => 'Nibo, Awka South',
        'state' => 'Anambra State',
        // Approximate position of Nibo; fine-tune in admin › Site settings.
        'latitude' => '6.1716',
        'longitude' => '7.0672',
        'check_in_time' => '14:00',
        'check_out_time' => '12:00',
        'facebook_url' => 'https://www.facebook.com/Officialmuzzyworld/',
        'instagram_url' => 'https://www.instagram.com/officialmuzzyworld/',
        'x_url' => '',
        'tiktok_url' => '',

        // Website text
        'hero_eyebrow' => 'Nibo · Awka South · Anambra State',
        'hero_title' => 'Where every stay feels like royalty',
        'hero_text' => 'Comfortable rooms and suites, a restaurant, bar and nightclub, gym, spa and an event hall for the moments that matter, all on 24-hour power.',
        'about_title' => 'Anambra’s home of rest, leisure and entertainment',
        'about_text' => "Muzzy World Entertainment Centre stands near the Eke-Nibo junction on Mbaukwu Road, a short drive from Awka. It brings together comfortable rooms and suites, a restaurant, a bar and nightclub, a gym, a spa and barbing salon, a cyber café and an event hall, so you can stay, unwind and celebrate in one place.\n\nWhether you are in town for work, a wedding or a weekend away, expect 24-hour power, fast Wi-Fi, secure parking and staff who remember your name.",
        'restaurant_title' => 'Restaurant, bar & Muzzy World Nite Life',
        'restaurant_text' => 'Professional chefs cook local and intercontinental dishes every day. When the sun goes down, the bar and nightclub come alive with cocktails and music.',
        'events_title' => 'An event hall for weddings, ceremonies and celebrations',
        'events_text' => 'Host your wedding reception, traditional ceremony, birthday or community event in our indoor hall, with catering from our kitchen, drinks from our bar and 24-hour power.',
        'booking_note' => 'Book now and pay at the hotel. We confirm every request by email, usually within a few hours.',
        'seo_title' => 'Hotel, leisure & entertainment centre in Nibo, Awka',
        'seo_description' => 'Book rooms and suites at Muzzy World Entertainment Centre, Eke-Nibo junction, Nibo, Awka South. Restaurant, bar & nightclub, gym, spa, barbing salon, cyber café and an event hall.',
        'privacy_policy' => '',
    ];

    private const string CACHE_KEY = 'site-settings';

    /**
     * Get every stored value, falling back to the defaults.
     *
     * @return array<string, string>
     */
    public static function values(): array
    {
        // Read once per request. Only saved values are cached; defaults are added on top
        // so settings introduced by a later update are never missing from an old cache.
        return once(fn (): array => array_merge(self::DEFAULTS, Cache::rememberForever(
            self::CACHE_KEY,
            fn (): array => static::query()->pluck('value', 'key')->map(fn (?string $value): string => (string) $value)->all(),
        )));
    }

    public static function get(string $key): string
    {
        return self::values()[$key] ?? '';
    }

    /**
     * @param  array<string, string|null>  $values
     */
    public static function put(array $values): void
    {
        foreach ($values as $key => $value) {
            static::query()->updateOrCreate(['key' => $key], ['value' => (string) $value]);
        }

        Cache::forget(self::CACHE_KEY);
        Once::flush();
    }

    public static function address(): string
    {
        return collect([self::get('street'), self::get('city'), self::get('state')])->filter()->implode(', ');
    }

    /**
     * Split a long text setting into paragraphs.
     *
     * @return list<string>
     */
    public static function paragraphs(string $key): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\R\s*\R/', self::get($key)) ?: [])));
    }

    /**
     * Get the privacy policy (Markdown): the hotel's own, or a starter version filled in with its details.
     */
    public static function privacyPolicy(): string
    {
        $saved = trim(self::get('privacy_policy'));

        if ($saved !== '') {
            return $saved;
        }

        $hotel = self::get('hotel_name');
        $email = self::get('email');
        $phone = self::get('phone');

        return <<<MARKDOWN
            This page explains what personal information {$hotel} collects through this website, why, and what you can ask us to do with it. We follow the Nigeria Data Protection Act 2023.

            ## What we collect

            When you request a booking we collect your **name**, **email address**, **phone number**, your **dates of stay**, the **number of guests** and any **special requests**. When you send a contact or event enquiry we collect your name, contact details and message. We also record your IP address to protect our forms from spam.

            ## Why we use it

            - To confirm and manage your booking, and contact you about your stay.
            - To answer your enquiry or prepare a quote for your event.
            - To meet legal duties, such as keeping a guest register.
            - To protect the website from spam and abuse.

            We do **not** sell your information or use it for unrelated marketing.

            ## Who can see it

            Only {$hotel} staff who need it can see your details. Our website host stores the data securely, and our email provider delivers booking emails.

            ## How long we keep it

            We keep booking records for six years for accounting and legal reasons, and enquiries for up to two years, then delete them.

            ## Your rights

            You can ask us to show you the information we hold about you, correct it, or delete it. Contact us at {$email} or call {$phone}. You may also complain to the Nigeria Data Protection Commission.

            ## Changes

            We may update this page. The latest version is always shown here.
            MARKDOWN;
    }
}
