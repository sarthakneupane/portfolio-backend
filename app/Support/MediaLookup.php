<?php

namespace App\Support;

use App\Models\Media;

/**
 * Request-scoped media cache so lists resolve covers and image blocks in one query.
 */
final class MediaLookup
{
    /** @var array<int, Media|null> */
    private array $items = [];

    /**
     * @param  iterable<int|string|null>  $ids
     */
    public function preload(iterable $ids): void
    {
        $missing = collect($ids)->filter()->map(fn ($id) => (int) $id)->unique()
            ->reject(fn (int $id) => array_key_exists($id, $this->items))->values();

        if ($missing->isEmpty()) {
            return;
        }

        $found = Media::query()->whereIn('id', $missing)->get()->keyBy('id');

        foreach ($missing as $id) {
            $this->items[$id] = $found->get($id);
        }
    }

    public function get(int|string|null $id): ?Media
    {
        if ($id === null || $id === '') {
            return null;
        }

        $this->preload([$id]);

        return $this->items[(int) $id];
    }
}
