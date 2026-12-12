<?php

use App\Services\FrontendRevalidator;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    config(['portfolio.frontend_url' => 'http://next.test', 'portfolio.revalidate.secret' => 's3cret']);
});

it('posts the unique queued tags once with the shared secret', function () {
    Http::fake();
    $revalidator = app(FrontendRevalidator::class);

    $revalidator->queue('site', 'projects');
    $revalidator->queue('site');

    Http::assertNothingSent();

    $revalidator->flush();

    Http::assertSentCount(1);
    Http::assertSent(fn (Request $request) => $request->url() === 'http://next.test/api/revalidate'
        && $request->hasHeader('x-revalidate-secret', 's3cret')
        && $request['tags'] === ['site', 'projects']);
});

it('sends nothing when there is nothing queued', function () {
    Http::fake();

    app(FrontendRevalidator::class)->flush();

    Http::assertNothingSent();
});

it('is disabled when the secret is blank', function () {
    config(['portfolio.revalidate.secret' => null]);
    Http::fake();
    $revalidator = app(FrontendRevalidator::class);

    $revalidator->queue('site');
    $revalidator->flush();

    expect($revalidator->isEnabled())->toBeFalse();
    Http::assertNothingSent();
});

it('swallows connection failures', function () {
    Http::fake(fn () => throw new ConnectionException('down'));
    $revalidator = app(FrontendRevalidator::class);
    $revalidator->queue('site');

    expect(fn () => $revalidator->flush())->not->toThrow(Throwable::class);
});

it('swallows error responses', function () {
    Http::fake(['*' => Http::response('', 500)]);
    $revalidator = app(FrontendRevalidator::class);
    $revalidator->queue('site');

    expect(fn () => $revalidator->flush())->not->toThrow(Throwable::class);
});
