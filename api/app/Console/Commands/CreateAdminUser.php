<?php

namespace App\Console\Commands;

use App\Models\Role;
use App\Models\User;
use App\Services\AuditLogger;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class CreateAdminUser extends Command
{
    protected $signature = 'admin:create-user';

    protected $description = 'Create a staff account that must enroll in authenticator-based 2FA';

    public function handle(AuditLogger $auditLogger): int
    {
        app(RolePermissionSeeder::class)->run();

        $operator = trim((string) $this->ask('Operator name'));
        $name = trim((string) $this->ask('Staff name'));
        $email = strtolower(trim((string) $this->ask('Staff email')));
        if ($operator === '' || $name === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $this->error('Enter an operator name, staff name, and valid email address.');

            return self::FAILURE;
        }

        if (User::query()->where('email', $email)->exists()) {
            $this->error('A user with that email address already exists.');

            return self::FAILURE;
        }

        $roles = ['moderator', 'admin', 'super_admin'];
        $roleName = $this->choice('Staff role', $roles, 'admin');
        $password = (string) $this->secret('Password (minimum 14 characters)');
        $confirmation = (string) $this->secret('Confirm password');

        if (! $this->isStrongPassword($password) || ! hash_equals($password, $confirmation)) {
            $this->error('Use a matching password with 14+ characters, upper/lowercase, a number, and a symbol.');

            return self::FAILURE;
        }

        if (! $this->confirm("Create {$roleName} account for {$email}?")) {
            return self::SUCCESS;
        }

        $role = Role::query()->where('name', $roleName)->firstOrFail();
        $user = User::query()->create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make($password),
            'role_id' => $role->getKey(),
        ]);

        $auditLogger->record(
            'staff.created',
            $user,
            after: ['email' => $email, 'role' => $roleName],
            actorLabel: $operator,
        );

        $this->info('Staff account created. Authenticator setup is required at first login.');

        return self::SUCCESS;
    }

    private function isStrongPassword(string $password): bool
    {
        return strlen($password) >= 14
            && preg_match('/[a-z]/', $password) === 1
            && preg_match('/[A-Z]/', $password) === 1
            && preg_match('/[0-9]/', $password) === 1
            && preg_match('/[^A-Za-z0-9]/', $password) === 1;
    }
}
