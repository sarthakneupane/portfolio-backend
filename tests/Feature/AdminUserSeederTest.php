<?php

use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Hash;

it('seeds the local admin account idempotently', function () {
    $this->seed(DatabaseSeeder::class);
    $this->seed(AdminUserSeeder::class);

    $admin = User::where('email', AdminUserSeeder::EMAIL)->sole();

    expect(User::count())->toBe(1)
        ->and(Hash::check('password', $admin->password))->toBeTrue();
});

it('lets the seeded admin log in', function () {
    $this->seed(AdminUserSeeder::class);

    $this->post('/admin/login', ['email' => AdminUserSeeder::EMAIL, 'password' => 'password'])
        ->assertRedirect('/admin');

    $this->assertAuthenticated();
});

it('does not seed the admin outside local and testing', function () {
    app()->detectEnvironment(fn () => 'production');

    app(AdminUserSeeder::class)->run();

    expect(User::count())->toBe(0);
});
