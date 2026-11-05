<?php

namespace App\Admin\Resources;

use App\Admin\AdminResource;
use App\Models\TravelPhoto;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class TravelPhotos extends AdminResource
{
    public static function key(): string
    {
        return 'travel-photos';
    }

    public static function model(): string
    {
        return TravelPhoto::class;
    }

    public static function title(): string
    {
        return 'Travel photos';
    }

    public static function singular(): string
    {
        return 'Travel photo';
    }

    public static function fields(): array
    {
        return [
            ['name' => 'theme', 'label' => 'Theme', 'type' => 'text'],
            ['name' => 'key', 'label' => 'Key', 'type' => 'text', 'hint' => 'Stable id used by the frontend.'],
            ['name' => 'aspect', 'label' => 'Aspect', 'type' => 'select', 'options' => TravelPhoto::ASPECTS],
            ['name' => 'media_id', 'label' => 'Photo', 'type' => 'media'],
        ];
    }

    public static function rules(?Model $record): array
    {
        return [
            'theme' => ['required', 'string', 'max:255'],
            'key' => ['required', 'string', 'max:100', 'alpha_dash', Rule::unique('travel_photos', 'key')->ignore($record?->getKey())],
            'aspect' => ['required', Rule::in(array_keys(TravelPhoto::ASPECTS))],
            'media_id' => ['nullable', 'integer', Rule::exists('media', 'id')->whereNull('deleted_at')],
        ];
    }
}
