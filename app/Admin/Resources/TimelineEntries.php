<?php

namespace App\Admin\Resources;

use App\Admin\AdminResource;
use App\Models\TimelineEntry;
use Illuminate\Database\Eloquent\Model;

class TimelineEntries extends AdminResource
{
    public static function key(): string
    {
        return 'timeline';
    }

    public static function model(): string
    {
        return TimelineEntry::class;
    }

    public static function title(): string
    {
        return 'Timeline';
    }

    public static function singular(): string
    {
        return 'Timeline entry';
    }

    public static function fields(): array
    {
        return [
            ['name' => 'title', 'label' => 'Title', 'type' => 'text'],
            ['name' => 'detail', 'label' => 'Detail', 'type' => 'textarea'],
        ];
    }

    public static function rules(?Model $record): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'detail' => ['required', 'string', 'max:2000'],
        ];
    }
}
