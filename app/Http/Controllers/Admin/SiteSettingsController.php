<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\Admin\MediaResource;
use App\Models\Media;
use App\Models\SiteSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SiteSettingsController extends Controller
{
    /** Form field → setting key (dots are not usable in top-level form names). */
    public const FIELDS = [
        'site_name' => 'site.name',
        'site_short_name' => 'site.short_name',
        'site_title' => 'site.title',
        'site_description' => 'site.description',
        'site_url' => 'site.url',
        'site_email' => 'site.email',
        'site_location' => 'site.location',
        'education' => 'education',
        'marquee_items' => 'marquee_items',
        'collab_areas' => 'collab_areas',
        'cv_media_id' => 'site.cv_media_id',
        'portrait_media_id' => 'site.portrait_media_id',
        'portrait2_media_id' => 'site.portrait2_media_id',
    ];

    public function edit(): View
    {
        $values = collect(self::FIELDS)->map(fn (string $key) => SiteSetting::read($key))->all();
        $mediaFields = ['cv_media_id', 'portrait_media_id', 'portrait2_media_id'];
        $media = Media::query()->whereIn('id', array_filter(array_map(fn ($f) => (int) old($f, $values[$f]), $mediaFields)))->get()->keyBy('id');

        return view('admin.settings', [
            'values' => $values,
            'previews' => collect($mediaFields)->mapWithKeys(fn (string $f) => [
                $f => ($m = $media->get((int) old($f, $values[$f]))) ? (new MediaResource($m))->resolve() : null,
            ])->all(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $mediaRule = ['nullable', 'integer', Rule::exists('media', 'id')->whereNull('deleted_at')];

        $data = $request->validate([
            'site_name' => ['required', 'string', 'max:120'],
            'site_short_name' => ['nullable', 'string', 'max:20'],
            'site_title' => ['nullable', 'string', 'max:255'],
            'site_description' => ['nullable', 'string', 'max:500'],
            'site_url' => ['nullable', 'url:http,https', 'max:255'],
            'site_email' => ['nullable', 'email', 'max:255'],
            'site_location' => ['nullable', 'string', 'max:120'],
            'education' => ['nullable', 'string', 'max:255'],
            'marquee_items' => ['nullable', 'array', 'max:40'],
            'marquee_items.*' => ['string', 'max:60'],
            'collab_areas' => ['nullable', 'array', 'max:20'],
            'collab_areas.*' => ['string', 'max:120'],
            'cv_media_id' => $mediaRule,
            'portrait_media_id' => $mediaRule,
            'portrait2_media_id' => $mediaRule,
        ]);

        DB::transaction(function () use ($data) {
            foreach (self::FIELDS as $field => $key) {
                $value = $data[$field] ?? null;

                if (in_array($field, ['marquee_items', 'collab_areas'], true)) {
                    $value = array_values(array_filter(array_map('trim', (array) ($value ?? []))));
                } elseif (str_ends_with($field, '_media_id')) {
                    $value = $value !== null ? (int) $value : null;
                }

                SiteSetting::write($key, $value);
            }
        });

        return redirect()->route('admin.settings.edit')->with('status', 'Settings saved.');
    }
}
