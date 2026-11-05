<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;

it('redirects guests to the login page', function () {
    $this->get('/admin')->assertRedirect('/admin/login');
    $this->get('/admin/login')->assertOk()->assertSee('Sign in');
});

it('signs in with valid credentials and shows the dashboard', function () {
    $user = User::factory()->create(['email' => 'admin@example.test', 'password' => 'secret-password']);

    $this->post('/admin/login', ['email' => 'ADMIN@example.test', 'password' => 'secret-password'])
        ->assertRedirect('/admin');

    $this->assertAuthenticatedAs($user);
    $this->get('/admin')->assertOk()->assertSee('Dashboard')->assertSee('Projects');
});

it('rejects wrong passwords and throttles after five attempts', function () {
    User::factory()->create(['email' => 'admin@example.test', 'password' => 'secret-password']);

    foreach (range(1, 5) as $attempt) {
        $this->post('/admin/login', ['email' => 'admin@example.test', 'password' => 'wrong'])
            ->assertSessionHasErrors(['email' => 'These credentials do not match our records.']);
    }

    $this->post('/admin/login', ['email' => 'admin@example.test', 'password' => 'secret-password'])
        ->assertSessionHasErrors('email');
    $this->assertGuest();
});

it('signs out', function () {
    $this->actingAs(User::factory()->create())
        ->post('/admin/logout')
        ->assertRedirect('/admin/login');

    $this->assertGuest();
});

it('creates an admin account from the console', function () {
    $this->artisan('admin:create', ['--name' => 'Sarthak', '--email' => 'me@example.test', '--password' => 'long-password-1'])
        ->assertSuccessful();

    $user = User::where('email', 'me@example.test')->sole();
    expect(Hash::check('long-password-1', $user->password))->toBeTrue();

    $this->artisan('admin:create', ['--name' => 'S', '--email' => 'me@example.test', '--password' => 'short'])
        ->assertFailed();
});

it('renders island mount points with JSON props', function () {
    $this->blade('<x-island name="tags-input" :props="[\'name\' => \'tech\', \'value\' => [\'PHP\']]" />')
        ->assertSee('data-island="tags-input"', false)
        ->assertSee('&quot;value&quot;:[&quot;PHP&quot;]', false);
});
