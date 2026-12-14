<?php

use App\Models\ContactMessage;
use App\Models\SocialLink;
use App\Models\User;

function validMessage(array $overrides = []): array
{
    return array_merge([
        'name' => 'Ada Visitor',
        'email' => 'ada@example.com',
        'subject' => 'Hello',
        'message' => 'I would love to work with you on something.',
    ], $overrides);
}

it('stores a message sent through the public API', function () {
    $this->postJson('/api/v1/messages', validMessage())->assertCreated();

    expect(ContactMessage::count())->toBe(1)
        ->and(ContactMessage::first()->email)->toBe('ada@example.com')
        ->and(ContactMessage::first()->isRead())->toBeFalse();
});

it('validates the public message', function () {
    $this->postJson('/api/v1/messages', validMessage(['email' => 'nope', 'message' => 'short']))
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['email', 'message']);

    expect(ContactMessage::count())->toBe(0);
});

it('silently drops honeypot submissions', function () {
    $this->postJson('/api/v1/messages', validMessage(['website' => 'http://spam.example']))->assertCreated();

    expect(ContactMessage::count())->toBe(0);
});

it('throttles message submissions', function () {
    foreach (range(1, 5) as $i) {
        $this->postJson('/api/v1/messages', validMessage())->assertCreated();
    }

    $this->postJson('/api/v1/messages', validMessage())->assertStatus(429);
});

it('requires login for the admin inbox', function () {
    $this->get('/admin/messages')->assertRedirect('/admin/login');
});

it('lists messages, toggles read with the button, and deletes them', function () {
    $this->actingAs(User::factory()->create());
    $message = ContactMessage::create(validMessage());

    $this->get('/admin/messages')->assertOk()->assertSee('Ada Visitor');
    $this->get('/admin/messages?filter=unread')->assertOk()->assertSee('Ada Visitor');

    // Opening a message leaves it unread and offers "Mark as read".
    $this->get("/admin/messages/{$message->id}")
        ->assertOk()
        ->assertSee('I would love to work with you')
        ->assertSee('Mark as read')
        ->assertDontSee('Mark as unread');
    expect($message->fresh()->isRead())->toBeFalse();

    $this->patch("/admin/messages/{$message->id}/read")->assertRedirect()->assertSessionHas('status', 'Marked as read.');
    expect($message->fresh()->isRead())->toBeTrue();

    $this->get("/admin/messages/{$message->id}")->assertSee('Mark as unread')->assertDontSee('Mark as read');
    $this->get('/admin/messages?filter=unread')->assertOk()->assertDontSee('Ada Visitor');

    $this->patch("/admin/messages/{$message->id}/read")->assertRedirect()->assertSessionHas('status', 'Marked as unread.');
    expect($message->fresh()->isRead())->toBeFalse();

    $this->delete("/admin/messages/{$message->id}")->assertRedirect('/admin/messages');
    expect(ContactMessage::count())->toBe(0);
});

it('renders the dashboard charts', function () {
    $this->actingAs(User::factory()->create());
    ContactMessage::create(validMessage());

    $this->get('/admin')->assertOk()->assertSee('Messages received')->assertSee('Article status')->assertSee('Unread messages');
});

it('renders list pages server-side without JavaScript', function () {
    $this->actingAs(User::factory()->create());
    SocialLink::create(['label' => 'GitHub Test Link', 'url' => 'https://github.com/x', 'sort_order' => 1]);

    $this->get('/admin/social-links')->assertOk()->assertSee('GitHub Test Link')->assertSee('data-sortable', false);
});

it('searches messages by name, email, subject and body, keeping the unread filter', function () {
    $this->actingAs(User::factory()->create());
    ContactMessage::create(['name' => 'Asha Rai', 'email' => 'asha@example.test', 'subject' => 'Booking site', 'message' => 'Need a booking platform.']);
    $read = ContactMessage::create(['name' => 'Bikash', 'email' => 'bikash@example.test', 'subject' => 'Hello', 'message' => 'Loved the booking article.']);
    $read->markAsRead();

    $this->get('/admin/messages?search=asha')->assertOk()->assertSee('Asha Rai')->assertDontSee('Bikash');
    $this->get('/admin/messages?search=booking')->assertOk()->assertSee('Asha Rai')->assertSee('Bikash');
    $this->get('/admin/messages?search=booking&filter=unread')->assertOk()->assertSee('Asha Rai')->assertDontSee('Bikash');
    $this->get('/admin/messages?search=zzz')->assertOk()->assertSee('No messages match your search.');
});
