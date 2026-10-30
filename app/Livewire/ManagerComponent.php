<?php

namespace App\Livewire;

use Livewire\Component;
use Symfony\Component\HttpFoundation\Response;

/**
 * Base for admin pages only managers may use. Livewire runs boot() on the first
 * load and on every button click, so receptionists can't call the page's actions.
 */
abstract class ManagerComponent extends Component
{
    public function boot(): void
    {
        abort_unless(auth()->user()?->isManager(), Response::HTTP_FORBIDDEN);
    }
}
