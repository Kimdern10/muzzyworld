<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="dark">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-white dark:bg-zinc-800">
        <flux:sidebar sticky collapsible="mobile" class="border-e border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900">
            <flux:sidebar.header>
                <x-app-logo :sidebar="true" href="{{ route('admin.dashboard') }}" wire:navigate />
                <flux:sidebar.collapse class="lg:hidden" />
            </flux:sidebar.header>

            @php
                $pendingBookings = \App\Models\Booking::query()->where('status', \App\Enums\BookingStatus::Pending)->count();
                $unreadEnquiries = \App\Models\Enquiry::query()->whereNull('read_at')->count();
            @endphp

            <flux:sidebar.nav>
                <flux:sidebar.group heading="Front desk" class="grid">
                    <flux:sidebar.item icon="home" :href="route('admin.dashboard')" :current="request()->routeIs('admin.dashboard')" wire:navigate>Dashboard</flux:sidebar.item>
                    <flux:sidebar.item icon="clipboard-document-list" :href="route('admin.bookings')" :current="request()->routeIs('admin.bookings*')" :badge="$pendingBookings ?: null" wire:navigate>Bookings</flux:sidebar.item>
                    <flux:sidebar.item icon="calendar-days" :href="route('admin.calendar')" :current="request()->routeIs('admin.calendar')" wire:navigate>Availability calendar</flux:sidebar.item>
                    <flux:sidebar.item icon="inbox" :href="route('admin.enquiries')" :current="request()->routeIs('admin.enquiries')" :badge="$unreadEnquiries ?: null" wire:navigate>Enquiries</flux:sidebar.item>
                </flux:sidebar.group>

                @if (auth()->user()->isManager())
                <flux:sidebar.group heading="Rooms & rates" class="grid">
                    <flux:sidebar.item icon="key" :href="route('admin.room-types')" :current="request()->routeIs('admin.room-types*')" wire:navigate>Rooms & room types</flux:sidebar.item>
                    <flux:sidebar.item icon="banknotes" :href="route('admin.rates')" :current="request()->routeIs('admin.rates')" wire:navigate>Seasonal prices</flux:sidebar.item>
                </flux:sidebar.group>

                <flux:sidebar.group heading="Website" class="grid">
                    <flux:sidebar.item icon="sparkles" :href="route('admin.facilities')" :current="request()->routeIs('admin.facilities')" wire:navigate>Facilities</flux:sidebar.item>
                    <flux:sidebar.item icon="photo" :href="route('admin.gallery')" :current="request()->routeIs('admin.gallery')" wire:navigate>Gallery</flux:sidebar.item>
                    <flux:sidebar.item icon="chat-bubble-left-right" :href="route('admin.testimonials')" :current="request()->routeIs('admin.testimonials')" wire:navigate>Testimonials</flux:sidebar.item>
                    <flux:sidebar.item icon="question-mark-circle" :href="route('admin.faqs')" :current="request()->routeIs('admin.faqs')" wire:navigate>FAQs</flux:sidebar.item>
                    <flux:sidebar.item icon="cog-6-tooth" :href="route('admin.settings')" :current="request()->routeIs('admin.settings')" wire:navigate>Site settings</flux:sidebar.item>
                    <flux:sidebar.item icon="users" :href="route('admin.staff')" :current="request()->routeIs('admin.staff')" wire:navigate>Staff logins</flux:sidebar.item>
                </flux:sidebar.group>
                @endif
            </flux:sidebar.nav>

            <flux:spacer />

            <flux:sidebar.nav>
                <flux:sidebar.item icon="globe-alt" :href="route('home')" target="_blank">View website</flux:sidebar.item>
                <flux:text class="px-3 text-xs">Signed in as {{ auth()->user()->staffRole()?->label() }}</flux:text>
            </flux:sidebar.nav>

            <x-desktop-user-menu class="hidden lg:block" :name="auth()->user()->name" />
        </flux:sidebar>

        <!-- Mobile User Menu -->
        <flux:header class="lg:hidden">
            <flux:sidebar.toggle class="lg:hidden" icon="bars-2" inset="left" />

            <flux:spacer />

            <flux:dropdown position="top" align="end">
                <flux:profile
                    :initials="auth()->user()->initials()"
                    icon-trailing="chevron-down"
                />

                <flux:menu>
                    <flux:menu.radio.group>
                        <div class="p-0 text-sm font-normal">
                            <div class="flex items-center gap-2 px-1 py-1.5 text-start text-sm">
                                <flux:avatar
                                    :name="auth()->user()->name"
                                    :initials="auth()->user()->initials()"
                                />

                                <div class="grid flex-1 text-start text-sm leading-tight">
                                    <flux:heading class="truncate">{{ auth()->user()->name }}</flux:heading>
                                    <flux:text class="truncate">{{ auth()->user()->email }}</flux:text>
                                </div>
                            </div>
                        </div>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <flux:menu.radio.group>
                        <flux:menu.item :href="route('profile.edit')" icon="cog" wire:navigate>
                            {{ __('Settings') }}
                        </flux:menu.item>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <form method="POST" action="{{ route('logout') }}" class="w-full">
                        @csrf
                        <flux:menu.item
                            as="button"
                            type="submit"
                            icon="arrow-right-start-on-rectangle"
                            class="w-full cursor-pointer"
                            data-test="logout-button"
                        >
                            {{ __('Log out') }}
                        </flux:menu.item>
                    </form>
                </flux:menu>
            </flux:dropdown>
        </flux:header>

        {{ $slot }}

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
