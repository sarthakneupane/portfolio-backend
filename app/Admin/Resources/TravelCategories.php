<?php

namespace App\Admin\Resources;

use App\Admin\AdminResource;
use App\Models\TravelCategory;
use App\Support\Slug;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class TravelCategories extends AdminResource
{
    public static function key(): string
    {
        return 'travel-categories';
    }

    public static function model(): string
    {
        return TravelCategory::class;
    }

    public static function title(): string
    {
        return 'Travel categories';
    }

    public static function singular(): string
    {
        return 'Travel category';
    }

    public static function fields(): array
    {
        return [['name' => 'name', 'label' => 'Name', 'type' => 'text', 'hint' => 'Also used as a filter on the travel page.']];
    }

    public static function rules(?Model $record): array
    {
        return ['name' => ['required', 'string', 'max:100', Rule::unique('travel_categories', 'name')->ignore($record?->getKey())]];
    }

    public static function save(Model $record, array $data): void
    {
        $record->fill([
            'name' => $data['name'],
            'slug' => Slug::unique(TravelCategory::query(), $data['name'], $record->getKey()),
        ])->save();
    }
}
