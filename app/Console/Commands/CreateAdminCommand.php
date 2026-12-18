<?php

namespace App\Console\Commands;

use App\Actions\Admin\CreateAdmin;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

use function Laravel\Prompts\password;
use function Laravel\Prompts\select;
use function Laravel\Prompts\text;

class CreateAdminCommand extends Command
{
    protected $signature = 'rokz:create-admin';

    protected $description = 'Create a super admin or moderator account for /admin';

    public function handle(CreateAdmin $createAdmin): int
    {
        $name = text('Name', required: true);
        $email = text('Email', required: true, validate: fn (string $value) => Validator::make(
            ['email' => $value],
            ['email' => ['email', 'unique:users,email']],
        )->errors()->first('email') ?: null);
        $secret = password('Password', required: true, validate: fn (string $value) => Validator::make(
            ['password' => $value],
            ['password' => [Password::min(12)]],
        )->errors()->first('password') ?: null);
        $role = select('Role', CreateAdmin::ROLES, default: 'moderator');

        $user = $createAdmin->handle($name, $email, $secret, $role);

        $this->components->info("Created {$role} {$user->email}. Sign in at ".url('/admin'));

        return self::SUCCESS;
    }
}
