<?php

namespace App\Admin\Resources;

use App\Admin\AdminResource;
use App\Models\SocialLink;
use Illuminate\Database\Eloquent\Model;

class SocialLinks extends AdminResource
{
    public static function key(): string
    {
        return 'social-links';
    }

    public static function model(): string
    {
        return SocialLink::class;
    }

    public static function title(): string
    {
        return 'Social links';
    }

    public static function singular(): string
    {
        return 'Social link';
    }

    public static function fields(): array
    {
        return [
            ['name' => 'label', 'label' => 'Label', 'type' => 'text'],
            ['name' => 'url', 'label' => 'URL', 'type' => 'url', 'hint' => 'Leave empty to show “coming soon”.'],
        ];
    }

    public static function rules(?Model $record): array
    {
        return [
            'label' => ['required', 'string', 'max:255'],
            'url' => ['nullable', 'url:http,https', 'max:500'],
        ];
    }

    public static function sublabel(Model $record): ?string
    {
        return $record->url ?? 'coming soon';
    }
}
