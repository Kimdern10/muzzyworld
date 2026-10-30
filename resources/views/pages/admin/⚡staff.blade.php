<?php

use App\Enums\StaffRole;
use App\Models\User;
use Flux\Flux;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Livewire\Attributes\Title;
use App\Livewire\ManagerComponent;

new #[Title('Staff logins')] class extends ManagerComponent
{
    public ?int $editingId = null;

    public string $name = '';

    public string $email = '';

    public string $role = 'receptionist';

    public string $password = '';

    public function edit(?int $id = null): void
    {
        $this->resetValidation();
        $user = $id ? $this->staff()->findOrFail($id) : null;
        $this->editingId = $user?->id;
        $this->name = $user->name ?? '';
        $this->email = $user->email ?? '';
        $this->role = $user?->staffRole()->value ?? StaffRole::Receptionist->value;
        $this->password = '';
        Flux::modal('staff')->show();
    }

    public function save(): void
    {
        $data = $this->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($this->editingId)],
            'role' => ['required', Rule::enum(StaffRole::class)],
            'password' => [$this->editingId ? 'nullable' : 'required', 'string', Password::default()],
        ]);

        $role = StaffRole::from($data['role']);

        if ($this->editingId === auth()->id() && $role !== StaffRole::Manager) {
            $this->addError('role', 'You cannot remove your own manager role.');

            return;
        }

        $user = $this->editingId ? $this->staff()->findOrFail($this->editingId) : new User;

        $user->forceFill([
            'name' => $data['name'],
            'email' => strtolower($data['email']),
            'is_admin' => true,
            'role' => $role,
            'email_verified_at' => $user->email_verified_at ?? now(),
        ]);

        if (filled($data['password'])) {
            $user->password = $data['password'];
        }

        $user->save();

        Flux::modal('staff')->close();
        Flux::toast(variant: 'success', text: "{$user->name} can log in as {$role->label()}.");
    }

    public function remove(int $id): void
    {
        $user = $this->staff()->findOrFail($id);

        if ($user->id === auth()->id()) {
            Flux::toast(variant: 'danger', text: 'You cannot remove your own login.');

            return;
        }

        $user->forceFill(['is_admin' => false, 'role' => null])->save();
        Flux::toast(variant: 'success', text: "{$user->name} can no longer open the admin.");
    }

    /**
     * @return \Illuminate\Database\Eloquent\Builder<User>
     */
    private function staff()
    {
        return User::query()->where('is_admin', true);
    }

    public function with(): array
    {
        return ['people' => $this->staff()->orderBy('name')->get()];
    }
};
?>

<div class="max-w-4xl space-y-6">
    <div class="flex flex-wrap items-end justify-between gap-4">
        <div>
            <flux:heading size="xl">Staff logins</flux:heading>
            <flux:text>Give each member of staff their own login. Receptionists can handle bookings; managers can change everything.</flux:text>
        </div>
        <flux:button variant="primary" icon="plus" wire:click="edit">Add staff</flux:button>
    </div>

    <div class="grid gap-3 sm:grid-cols-2">
        @foreach (StaffRole::cases() as $case)
            <div class="rounded-xl border border-zinc-200 p-4 dark:border-zinc-700">
                <flux:heading>{{ $case->label() }}</flux:heading>
                <flux:text class="mt-1">{{ $case->description() }}</flux:text>
            </div>
        @endforeach
    </div>

    <div class="divide-y divide-zinc-200 rounded-xl border border-zinc-200 dark:divide-zinc-700 dark:border-zinc-700">
        @foreach ($people as $person)
            <div wire:key="staff-{{ $person->id }}" class="flex flex-wrap items-center justify-between gap-3 p-4">
                <div class="flex items-center gap-3">
                    <flux:avatar :name="$person->name" :initials="$person->initials()" size="sm" />
                    <div>
                        <p class="font-medium">{{ $person->name }} @if ($person->id === auth()->id())<span class="text-sm text-zinc-500">(you)</span>@endif</p>
                        <flux:text>{{ $person->email }}</flux:text>
                    </div>
                </div>
                <div class="flex items-center gap-2">
                    <flux:badge size="sm" :color="$person->isManager() ? 'red' : 'sky'">{{ $person->staffRole()?->label() }}</flux:badge>
                    <flux:button size="sm" wire:click="edit({{ $person->id }})">Edit</flux:button>
                    @if ($person->id !== auth()->id())
                        <flux:button size="sm" variant="ghost" icon="user-minus" wire:click="remove({{ $person->id }})" wire:confirm="Remove {{ $person->name }}'s access to the admin?" aria-label="Remove access" />
                    @endif
                </div>
            </div>
        @endforeach
    </div>

    <flux:modal name="staff" class="md:w-[30rem]">
        <form wire:submit="save" class="space-y-5">
            <flux:heading size="lg">{{ $editingId ? 'Edit staff login' : 'Add staff' }}</flux:heading>
            <flux:input wire:model="name" label="Full name" />
            <flux:input wire:model="email" type="email" label="Email (used to log in)" />
            <flux:select wire:model="role" label="Role">
                @foreach (StaffRole::cases() as $case)
                    <flux:select.option :value="$case->value">{{ $case->label() }}</flux:select.option>
                @endforeach
            </flux:select>
            <flux:input wire:model="password" type="password" viewable :label="$editingId ? 'New password (leave empty to keep the current one)' : 'Password'" />
            <flux:text class="text-xs">Tell the person their email and password. They can change the password later in their settings.</flux:text>
            <div class="flex justify-end"><flux:button type="submit" variant="primary">Save</flux:button></div>
        </form>
    </flux:modal>
</div>
