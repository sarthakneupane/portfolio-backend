<?php

namespace App\Admin\Resources;

use App\Admin\AdminResource;
use App\Models\NavLink;
use Illuminate\Database\Eloquent\Model;

class NavLinks extends AdminResource
{
    public static function key(): string
    {
        return 'nav-links';
    }

    public static function model(): string
    {
        return NavLink::class;
    }

    public static function title(): string
    {
        return 'Navigation';
    }

    public static function singular(): string
    {
        return 'Navigation link';
    }

    public static function fields(): array
    {
        return [
            ['name' => 'label', 'label' => 'Label', 'type' => 'text'],
            ['name' => 'href', 'label' => 'Link', 'type' => 'text', 'hint' => 'A site path like /travel or a full URL.'],
            ['name' => 'is_visible', 'label' => 'Show in the menu', 'type' => 'checkbox'],
        ];
    }

    public static function rules(?Model $record): array
    {
        return [
            'label' => ['required', 'string', 'max:255'],
            'href' => ['required', 'string', 'max:500'],
            'is_visible' => ['boolean'],
        ];
    }

    public static function sublabel(Model $record): ?string
    {
        return $record->href.($record->is_visible ? '' : ' · hidden');
    }
}
