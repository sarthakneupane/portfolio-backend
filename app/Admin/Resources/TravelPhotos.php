<?php

namespace App\Admin\Resources;

use App\Admin\AdminResource;
use App\Models\TravelPhoto;
use App\Support\GalleryField;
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

    public static function usesModal(): bool
    {
        return false;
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
            ['name' => 'gallery_media_ids', 'label' => 'Gallery images', 'type' => 'gallery', 'hint' => 'Extra photos shown when this frame is opened. The photo above is the cover and is always shown first.'],
        ];
    }

    public static function rules(?Model $record): array
    {
        return [
            'theme' => ['required', 'string', 'max:255'],
            'key' => ['required', 'string', 'max:100', 'alpha_dash', Rule::unique('travel_photos', 'key')->ignore($record?->getKey())],
            'aspect' => ['required', Rule::in(array_keys(TravelPhoto::ASPECTS))],
            'media_id' => ['nullable', 'integer', Rule::exists('media', 'id')->whereNull('deleted_at')],
            'gallery_media_ids' => GalleryField::rules(),
        ];
    }

    public static function values(Model $record): array
    {
        return [
            ...parent::values($record),
            'gallery_media_ids' => $record instanceof TravelPhoto ? $record->galleryMediaIds() : [],
        ];
    }

    public static function save(Model $record, array $data): void
    {
        $hasGallery = array_key_exists('gallery_media_ids', $data);
        $ids = GalleryField::parse($data['gallery_media_ids'] ?? null);
        unset($data['gallery_media_ids']);

        parent::save($record, $data);

        if ($hasGallery && $record instanceof TravelPhoto) {
            $record->syncGallery($ids);
        }
    }
}
