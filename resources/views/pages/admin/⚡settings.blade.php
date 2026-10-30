<?php

use App\Models\Setting;
use Flux\Flux;
use Livewire\Attributes\Title;
use App\Livewire\ManagerComponent;

new #[Title('Site settings')] class extends ManagerComponent
{
    /** @var array<string, string> */
    public array $values = [];

    /**
     * Field groups shown on the page: key => [label, type].
     *
     * @var array<string, array<string, array{0: string, 1: string}>>
     */
    public const array GROUPS = [
        'Hotel details' => [
            'hotel_name' => ['Hotel name', 'text'],
            'tagline' => ['Tagline (footer)', 'text'],
            'phone' => ['Phone', 'text'],
            'whatsapp' => ['WhatsApp number (with country code, e.g. 2348030000000)', 'text'],
            'email' => ['Public email', 'email'],
            'notification_email' => ['Send booking and enquiry alerts to', 'email'],
            'street' => ['Street address', 'text'],
            'city' => ['City', 'text'],
            'state' => ['State', 'text'],
            'latitude' => ['Map latitude', 'text'],
            'longitude' => ['Map longitude', 'text'],
            'check_in_time' => ['Check-in time', 'time'],
            'check_out_time' => ['Check-out time', 'time'],
        ],
        'Social media' => [
            'facebook_url' => ['Facebook link', 'url'],
            'instagram_url' => ['Instagram link', 'url'],
            'x_url' => ['X (Twitter) link', 'url'],
            'tiktok_url' => ['TikTok link', 'url'],
        ],
        'Home page text' => [
            'hero_eyebrow' => ['Hero small text', 'text'],
            'hero_title' => ['Hero headline', 'text'],
            'hero_text' => ['Hero paragraph', 'textarea'],
            'about_title' => ['Welcome heading', 'text'],
            'about_text' => ['Welcome text (empty line between paragraphs)', 'textarea'],
            'restaurant_title' => ['Dining heading', 'text'],
            'restaurant_text' => ['Dining text', 'textarea'],
            'events_title' => ['Events heading', 'text'],
            'events_text' => ['Events text', 'textarea'],
            'booking_note' => ['Booking note', 'textarea'],
        ],
        'Search engines' => [
            'seo_title' => ['Home page title for Google', 'text'],
            'seo_description' => ['Home page description for Google', 'textarea'],
        ],
        'Privacy policy' => [
            'privacy_policy' => ['Privacy policy (Markdown). Leave empty to use the standard policy.', 'textarea'],
        ],
    ];

    public function mount(): void
    {
        $this->values = collect(Setting::values())->only(array_merge(...array_map('array_keys', array_values(self::GROUPS))))->all();
    }

    public function save(): void
    {
        $this->validate([
            'values.hotel_name' => ['required', 'string', 'max:100'],
            'values.email' => ['required', 'email'],
            'values.notification_email' => ['required', 'email'],
            'values.phone' => ['required', 'string', 'max:40'],
            'values.whatsapp' => ['nullable', 'regex:/^\d{8,15}$/'],
            'values.latitude' => ['required', 'numeric', 'between:-90,90'],
            'values.longitude' => ['required', 'numeric', 'between:-180,180'],
            'values.check_in_time' => ['required', 'date_format:H:i'],
            'values.check_out_time' => ['required', 'date_format:H:i'],
            'values.facebook_url' => ['nullable', 'url'],
            'values.instagram_url' => ['nullable', 'url'],
            'values.x_url' => ['nullable', 'url'],
            'values.tiktok_url' => ['nullable', 'url'],
            'values.privacy_policy' => ['nullable', 'string', 'max:20000'],
            'values.*' => ['nullable', 'string', 'max:20000'],
        ], ['values.whatsapp.regex' => 'Use digits only, with the country code (e.g. 2348030000000).'], ['values.hotel_name' => 'hotel name']);

        Setting::put($this->values);
        Flux::toast(variant: 'success', text: 'Settings saved.');
    }
};
?>

<form wire:submit="save" class="max-w-4xl space-y-8">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:heading size="xl">Site settings</flux:heading>
            <flux:text>Hotel details, contact information and the text on the website.</flux:text>
        </div>
        <flux:button type="submit" variant="primary">Save settings</flux:button>
    </div>

    @foreach ($this::GROUPS as $group => $fields)
        <section class="space-y-5 rounded-xl border border-zinc-200 p-6 dark:border-zinc-700">
            <flux:heading size="lg">{{ $group }}</flux:heading>
            <div class="grid gap-5 sm:grid-cols-2">
                @foreach ($fields as $key => [$label, $type])
                    @if ($type === 'textarea')
                        <div class="sm:col-span-2"><flux:textarea wire:model="values.{{ $key }}" :label="$label" :rows="$key === 'privacy_policy' ? 12 : 3" /></div>
                    @else
                        <flux:input wire:model="values.{{ $key }}" :type="$type" :label="$label" />
                    @endif
                @endforeach
            </div>
        </section>
    @endforeach

    <div class="flex justify-end"><flux:button type="submit" variant="primary">Save settings</flux:button></div>
</form>
