<?php

use App\Models\User;

it('hosts the media library island', function () {
    $this->actingAs(User::factory()->create())
        ->get('/admin/media')
        ->assertOk()
        ->assertSee('Media library')
        ->assertSee('data-island="media-library"', false);
});
