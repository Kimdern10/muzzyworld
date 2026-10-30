<?php

namespace App\Enums;

enum StaffRole: string
{
    /** Everything, including prices, rooms, website content, settings and staff logins. */
    case Manager = 'manager';

    /** Front desk: dashboard, bookings (confirm, check in/out, cancel), calendar and enquiries. */
    case Receptionist = 'receptionist';

    public function label(): string
    {
        return match ($this) {
            self::Manager => 'Manager',
            self::Receptionist => 'Receptionist',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Manager => 'Everything, including rooms, prices, website content, settings and staff.',
            self::Receptionist => 'Bookings, calendar and enquiries: confirm, check guests in and out, cancel.',
        };
    }
}
