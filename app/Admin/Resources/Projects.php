<?php

namespace App\Admin\Resources;

use App\Admin\AdminResource;
use App\Models\Project;
use App\Support\Slug;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

class Projects extends AdminResource
{
    public static function key(): string
    {
        return 'projects';
    }

    public static function model(): string
    {
        return Project::class;
    }

    public static function title(): string
    {
        return 'Projects';
    }

    public static function singular(): string
    {
        return 'Project';
    }

    public static function fields(): array
    {
        return [
            ['name' => 'title', 'label' => 'Title', 'type' => 'text'],
            ['name' => 'slug', 'label' => 'Slug', 'type' => 'text', 'hint' => 'Leave empty to generate from the title.'],
            ['name' => 'category', 'label' => 'Category', 'type' => 'text', 'hint' => 'Shown above the title, e.g. TRANSPORTATION & BOOKING.'],
            ['name' => 'description', 'label' => 'Description', 'type' => 'textarea'],
            ['name' => 'highlights', 'label' => 'Highlights', 'type' => 'tags'],
            ['name' => 'tech', 'label' => 'Technologies', 'type' => 'tags'],
            ['name' => 'href', 'label' => 'Project URL', 'type' => 'url', 'hint' => 'Only when a real URL exists.'],
            ['name' => 'cover_media_id', 'label' => 'Cover image', 'type' => 'media'],
            ['name' => 'is_visible', 'label' => 'Show on the site', 'type' => 'checkbox'],
        ];
    }

    public static function rules(?Model $record): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'alpha_dash', Rule::unique('projects', 'slug')->ignore($record?->getKey())],
            'category' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:5000'],
            'highlights' => ['nullable', 'array', 'max:30'],
            'highlights.*' => ['string', 'max:255'],
            'tech' => ['nullable', 'array', 'max:30'],
            'tech.*' => ['string', 'max:100'],
            'href' => ['nullable', 'url:http,https', 'max:500'],
            'cover_media_id' => ['nullable', 'integer', Rule::exists('media', 'id')->whereNull('deleted_at')],
            'is_visible' => ['boolean'],
        ];
    }

    public static function sublabel(Model $record): ?string
    {
        return $record->category.($record->is_visible ? '' : ' · hidden');
    }

    public static function save(Model $record, array $data): void
    {
        $data['slug'] = Slug::unique(Project::query(), ($data['slug'] ?? null) ?: $data['title'], $record->getKey());
        $data['highlights'] = static::cleanList($data['highlights'] ?? null);
        $data['tech'] = static::cleanList($data['tech'] ?? null);
        $record->fill($data)->save();
    }
}
