<?php

namespace App\Admin;

use Illuminate\Database\Eloquent\Model;

/**
 * A simple, ordered admin collection rendered by ResourceController.
 */
abstract class AdminResource
{
    /** URL segment, e.g. "projects". */
    abstract public static function key(): string;

    /** @return class-string<Model> */
    abstract public static function model(): string;

    abstract public static function title(): string;

    abstract public static function singular(): string;

    /**
     * @return list<array{name: string, label: string, type: string, options?: array<string, string>, hint?: string, accept?: string}>
     */
    abstract public static function fields(): array;

    /** @return array<string, mixed> */
    abstract public static function rules(?Model $record): array;

    /** Add/edit open in a dialog on the list page; false renders a full-page form instead. */
    public static function usesModal(): bool
    {
        return true;
    }

    public static function table(): string
    {
        $model = static::model();

        return (new $model)->getTable();
    }

    public static function label(Model $record): string
    {
        return (string) $record->getAttribute(static::fields()[0]['name']);
    }

    public static function sublabel(Model $record): ?string
    {
        return null;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function save(Model $record, array $data): void
    {
        $record->fill($data)->save();
    }

    /** @return array<string, mixed> */
    public static function values(Model $record): array
    {
        return collect(static::fields())->mapWithKeys(fn (array $field) => [$field['name'] => $record->getAttribute($field['name'])])->all();
    }

    /** @return list<string> */
    public static function cleanList(mixed $value): array
    {
        return array_values(array_filter(array_map(fn ($item) => trim((string) $item), (array) ($value ?? [])), fn (string $item) => $item !== ''));
    }
}
