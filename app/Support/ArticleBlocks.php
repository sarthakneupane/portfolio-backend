<?php

namespace App\Support;

use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Rules for the typed article blocks the frontend renders
 * (frontend/types/article.ts: heading, paragraph, image, quote, route, tips).
 */
final class ArticleBlocks
{
    public const TYPES = ['heading', 'paragraph', 'image', 'quote', 'route', 'tips'];

    /**
     * @return array<string, list<string>> errors keyed "blocks.{index}.{field}"
     */
    public static function validate(mixed $blocks): array
    {
        if (! is_array($blocks) || ! array_is_list($blocks)) {
            return ['blocks' => ['The content blocks must be a list.']];
        }

        $errors = [];

        foreach ($blocks as $index => $block) {
            $type = is_array($block) ? ($block['type'] ?? null) : null;

            if (! in_array($type, self::TYPES, true)) {
                $errors["blocks.{$index}.type"] = ['Choose a valid block type.'];

                continue;
            }

            $validator = Validator::make($block, self::rules($type));

            foreach ($validator->errors()->messages() as $field => $messages) {
                $errors["blocks.{$index}.{$field}"] = $messages;
            }
        }

        return $errors;
    }

    /**
     * @param  list<array<string, mixed>>  $blocks
     * @return list<array<string, mixed>>
     */
    public static function normalize(array $blocks): array
    {
        return array_values(array_map(function (array $block): array {
            return match ($block['type']) {
                'heading' => [
                    'type' => 'heading',
                    'id' => Str::slug((string) (($block['id'] ?? '') ?: $block['text'])),
                    'text' => trim((string) $block['text']),
                ],
                'paragraph', 'quote' => ['type' => $block['type'], 'text' => trim((string) $block['text'])],
                // media_id is always present (null = placeholder until an image is chosen); empty captions are dropped.
                'image' => array_filter([
                    'type' => 'image',
                    'media_id' => isset($block['media_id']) && $block['media_id'] !== '' ? (int) $block['media_id'] : null,
                    'caption' => trim((string) ($block['caption'] ?? '')) ?: null,
                ], fn ($value, $key) => $key === 'media_id' || $value !== null, ARRAY_FILTER_USE_BOTH),
                'route' => [
                    'type' => 'route',
                    'title' => trim((string) $block['title']),
                    'stages' => array_values(array_map(fn (array $stage) => [
                        'label' => trim((string) $stage['label']),
                        'detail' => trim((string) $stage['detail']),
                    ], $block['stages'])),
                ],
                'tips' => [
                    'type' => 'tips',
                    'title' => trim((string) $block['title']),
                    'items' => array_values(array_filter(array_map(fn ($item) => trim((string) $item), $block['items']), fn ($item) => $item !== '')),
                ],
            };
        }, $blocks));
    }

    /**
     * @return list<int>
     */
    public static function mediaIds(?array $blocks): array
    {
        return array_values(array_unique(array_map('intval', array_filter(
            array_map(fn ($block) => is_array($block) && ($block['type'] ?? null) === 'image' ? ($block['media_id'] ?? null) : null, $blocks ?? []),
        ))));
    }

    public static function readingTime(?array $blocks): string
    {
        $words = 0;
        $blocks ??= [];

        array_walk_recursive($blocks, function ($value, $key) use (&$words) {
            if (is_string($value) && in_array($key, ['text', 'caption', 'title', 'label', 'detail'], true)) {
                $words += str_word_count($value);
            } elseif (is_string($value) && is_int($key)) {
                $words += str_word_count($value); // tips items
            }
        });

        return max(1, (int) ceil($words / 200)).' min read';
    }

    /**
     * @return array<string, mixed>
     */
    private static function rules(string $type): array
    {
        return match ($type) {
            'heading' => ['id' => ['nullable', 'string', 'max:100'], 'text' => ['required', 'string', 'max:255']],
            'paragraph' => ['text' => ['required', 'string', 'max:10000']],
            'quote' => ['text' => ['required', 'string', 'max:2000']],
            'image' => [
                'media_id' => ['nullable', 'integer', Rule::exists('media', 'id')->whereNull('deleted_at')],
                'caption' => ['nullable', 'string', 'max:500'],
            ],
            'route' => [
                'title' => ['required', 'string', 'max:255'],
                'stages' => ['required', 'array', 'min:1', 'max:50'],
                'stages.*.label' => ['required', 'string', 'max:255'],
                'stages.*.detail' => ['required', 'string', 'max:2000'],
            ],
            'tips' => [
                'title' => ['required', 'string', 'max:255'],
                'items' => ['required', 'array', 'min:1', 'max:50'],
                'items.*' => ['required', 'string', 'max:500'],
            ],
        };
    }
}
