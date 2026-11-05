<?php

namespace App\Admin\Resources;

use App\Admin\AdminResource;
use App\Models\SkillGroup;
use Illuminate\Database\Eloquent\Model;

class SkillGroups extends AdminResource
{
    public static function key(): string
    {
        return 'skill-groups';
    }

    public static function model(): string
    {
        return SkillGroup::class;
    }

    public static function title(): string
    {
        return 'Skills';
    }

    public static function singular(): string
    {
        return 'Skill group';
    }

    public static function fields(): array
    {
        return [
            ['name' => 'title', 'label' => 'Group title', 'type' => 'text'],
            ['name' => 'items', 'label' => 'Skills', 'type' => 'tags', 'hint' => 'In display order.'],
        ];
    }

    public static function rules(?Model $record): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'items' => ['nullable', 'array', 'max:100'],
            'items.*' => ['string', 'max:100'],
        ];
    }

    public static function sublabel(Model $record): ?string
    {
        return $record->skills->pluck('name')->implode(', ');
    }

    public static function values(Model $record): array
    {
        return ['title' => $record->title, 'items' => $record->exists ? $record->skills->pluck('name')->all() : []];
    }

    public static function save(Model $record, array $data): void
    {
        $record->fill(['title' => $data['title']])->save();
        $names = array_values(array_unique(static::cleanList($data['items'] ?? null)));

        $record->skills()->whereNotIn('name', $names)->delete();
        foreach ($names as $index => $name) {
            $record->skills()->updateOrCreate(['name' => $name], ['sort_order' => $index + 1]);
        }
    }
}
