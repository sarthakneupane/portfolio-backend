<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Creates the local development admin account (password: "password").
 * Only runs in the local and testing environments, so production never gets
 * a known-password account; there use `php artisan admin:create`.
 */
class AdminUserSeeder extends Seeder
{
    public const EMAIL = 'neupanesarthak3000@gmail.com';

    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            return;
        }

        User::updateOrCreate(
            ['email' => self::EMAIL],
            ['name' => 'Admin', 'password' => 'password'],
        );
    }
}
