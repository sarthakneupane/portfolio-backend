<?php

use App\Models\Project;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    config(['portfolio.frontend_url' => 'http://next.test', 'portfolio.revalidate.secret' => 's3cret']);
});

function makeProject(string $slug): Project
{
    return Project::create(['slug' => $slug, 'title' => strtoupper($slug), 'category' => 'c', 'description' => 'd']);
}

it('queues tags on model changes and flushes them once when the app terminates', function () {
    Http::fake();

    SiteSetting::write('site.name', 'X');
    makeProject('a');

    Http::assertNothingSent();

    app()->terminate();

    Http::assertSentCount(1);
    Http::assertSent(fn (Request $request) => $request['tags'] === ['site', 'projects']);
});

it('revalidates the resource tag after a reorder request', function () {
    Http::fake();
    $this->actingAs(User::factory()->create());
    config(['portfolio.revalidate.secret' => null]);
    $a = makeProject('a');
    $b = makeProject('b');
    config(['portfolio.revalidate.secret' => 's3cret']);

    $this->postJson('/admin/api/reorder', ['resource' => 'projects', 'ids' => [$b->id, $a->id]])->assertOk();

    Http::assertSentCount(1);
    Http::assertSent(fn (Request $request) => $request['tags'] === ['projects']);
});

it('does not fail the admin request when the frontend is down', function () {
    $attempts = 0;
    Http::fake(function () use (&$attempts) {
        $attempts++;

        throw new ConnectionException('down');
    });
    $this->actingAs(User::factory()->create());
    config(['portfolio.revalidate.secret' => null]);
    $a = makeProject('a');
    config(['portfolio.revalidate.secret' => 's3cret']);

    $this->postJson('/admin/api/reorder', ['resource' => 'projects', 'ids' => [$a->id]])->assertOk();

    expect($attempts)->toBe(1);
});

it('sends nothing without a secret', function () {
    config(['portfolio.revalidate.secret' => null]);
    Http::fake();

    makeProject('a');
    app()->terminate();

    Http::assertNothingSent();
});
