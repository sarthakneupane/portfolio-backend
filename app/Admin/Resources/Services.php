<?php

namespace App\Admin\Resources;

use App\Admin\AdminResource;
use App\Models\Service;
use Illuminate\Database\Eloquent\Model;

class Services extends AdminResource
{
    public static function key(): string
    {
        return 'services';
    }

    public static function model(): string
    {
        return Service::class;
    }

    public static function title(): string
    {
        return 'Services';
    }

    public static function singular(): string
    {
        return 'Service';
    }

    public static function fields(): array
    {
        return [
            ['name' => 'title', 'label' => 'Title', 'type' => 'text'],
            ['name' => 'body', 'label' => 'Description', 'type' => 'textarea'],
            ['name' => 'tech', 'label' => 'Tools line', 'type' => 'text', 'hint' => 'e.g. React · Next.js · Laravel'],
            ['name' => 'cta_label', 'label' => 'Button label', 'type' => 'text'],
            ['name' => 'cta_href', 'label' => 'Button link', 'type' => 'text', 'hint' => 'A site path like /work or a full URL.'],
        ];
    }

    public static function rules(?Model $record): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:2000'],
            'tech' => ['nullable', 'string', 'max:255'],
            'cta_label' => ['nullable', 'string', 'max:255'],
            'cta_href' => ['nullable', 'string', 'max:500'],
        ];
    }
}
