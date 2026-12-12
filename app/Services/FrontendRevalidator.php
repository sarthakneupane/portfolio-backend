<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Tells the Next.js site which cache tags changed so edits show up immediately.
 *
 * Tags are collected while the request runs and sent once when the application terminates,
 * i.e. after the response and after every database transaction has finished. A failing or
 * unreachable frontend is logged and never affects the admin request.
 */
class FrontendRevalidator
{
    /** @var array<string, true> */
    private array $pending = [];

    private bool $flushScheduled = false;

    public function isEnabled(): bool
    {
        return filled(config('portfolio.revalidate.secret'));
    }

    public function queue(string ...$tags): void
    {
        if (! $this->isEnabled()) {
            return;
        }

        foreach ($tags as $tag) {
            $this->pending[$tag] = true;
        }

        if (! $this->flushScheduled) {
            $this->flushScheduled = true;
            app()->terminating(fn () => $this->flush());
        }
    }

    public function flush(): void
    {
        $tags = array_keys($this->pending);
        $this->pending = [];
        $this->flushScheduled = false;

        if ($tags === [] || ! $this->isEnabled()) {
            return;
        }

        try {
            $response = Http::timeout((int) config('portfolio.revalidate.timeout'))
                ->withHeaders(['x-revalidate-secret' => (string) config('portfolio.revalidate.secret')])
                ->acceptJson()
                ->post(config('portfolio.frontend_url').'/api/revalidate', ['tags' => $tags]);

            if ($response->failed()) {
                Log::warning('Frontend revalidation was rejected.', ['status' => $response->status(), 'tags' => $tags]);
            }
        } catch (Throwable $exception) {
            Log::warning('Frontend revalidation failed.', ['error' => $exception->getMessage(), 'tags' => $tags]);
        }
    }
}
