<?php

namespace App\Console\Commands;

use App\Concerns\PasswordValidationRules;
use App\Enums\StaffRole;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

#[Signature('app:create-admin {--name= : The manager\'s name} {--email= : The email used to log in} {--password= : The password (you will be asked if left out)} {--role=manager : manager or receptionist}')]
#[Description('Create a staff login (manager or receptionist), or update an existing one')]
class CreateAdmin extends Command
{
    use PasswordValidationRules;

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $email = $this->option('email') ?: text('Email address to log in with', required: true);
        $user = User::query()->where('email', strtolower($email))->first();

        $name = $this->option('name') ?: ($user->name ?? text('Your name', default: 'Hotel Manager', required: true));
        $password = $this->option('password') ?: password('Password (at least 8 characters)', required: true);

        $validator = Validator::make(
            ['name' => $name, 'email' => $email, 'password' => $password, 'password_confirmation' => $password],
            ['name' => ['required', 'string', 'max:255'], 'email' => ['required', 'email', 'max:255'], 'password' => $this->passwordRules()],
        );

        $role = StaffRole::tryFrom(strtolower((string) $this->option('role')));

        if (! $role) {
            $this->components->error('The role must be "manager" or "receptionist".');

            return self::FAILURE;
        }

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->components->error($error);
            }

            return self::FAILURE;
        }

        $user ??= new User;

        $user->forceFill([
            'name' => $name,
            'email' => strtolower($email),
            'password' => $password,
            'is_admin' => true,
            'role' => $role,
            'email_verified_at' => $user->email_verified_at ?? now(),
        ])->save();

        $this->components->info("{$user->email} can now log in as {$role->label()} at ".route('login'));

        return self::SUCCESS;
    }
}
