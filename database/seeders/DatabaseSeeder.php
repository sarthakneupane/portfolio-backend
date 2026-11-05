<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the portfolio content, plus the local admin account outside production.
     * Production admin accounts are created with `php artisan admin:create`.
     */
    public function run(): void
    {
        $this->call([PortfolioSeeder::class, AdminUserSeeder::class]);
    }
}
