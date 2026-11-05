<?php

namespace App\Admin\Resources;

use App\Admin\AdminResource;
use App\Models\CreativeItem;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class CreativeItems extends AdminResource
{
    public static function key(): string
    {
        return 'creative-items';
    }

    public static function model(): string
    {
        return CreativeItem::class;
    }

    public static function title(): string
    {
        return 'Creative work';
    }

    public static function singular(): string
    {
        return 'Creative item';
    }

    public static function fields(): array
    {
        return [
            ['name' => 'title', 'label' => 'Title', 'type' => 'text'],
            ['name' => 'key', 'label' => 'Key', 'type' => 'text', 'hint' => 'Stable id used by the frontend, e.g. graphic.'],
            ['name' => 'discipline', 'label' => 'Discipline', 'type' => 'text'],
            ['name' => 'shape', 'label' => 'Gallery shape', 'type' => 'select', 'options' => CreativeItem::SHAPES],
            ['name' => 'media_id', 'label' => 'Image', 'type' => 'media'],
        ];
    }

    public static function rules(?Model $record): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'key' => ['required', 'string', 'max:100', 'alpha_dash', Rule::unique('creative_items', 'key')->ignore($record?->getKey())],
            'discipline' => ['required', 'string', 'max:255'],
            'shape' => ['required', Rule::in(array_keys(CreativeItem::SHAPES))],
            'media_id' => ['nullable', 'integer', Rule::exists('media', 'id')->whereNull('deleted_at')],
        ];
    }

    public static function sublabel(Model $record): ?string
    {
        return "{$record->discipline} · {$record->shape}";
    }
}
