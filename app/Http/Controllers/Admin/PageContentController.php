<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Resources\Admin\MediaResource;
use App\Models\Media;
use App\Models\SiteSetting;
use App\Support\PageCopy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PageContentController extends Controller
{
    public function edit(): View
    {
        $sections = PageCopy::sections();
        $values = PageCopy::formValues(SiteSetting::allValues());

        $mediaIds = collect($sections)->flatMap(fn (array $definition, string $section) => collect($definition['fields'])
            ->filter(fn (array $spec) => $spec['type'] === PageCopy::MEDIA)
            ->keys()
            ->map(fn (string $field) => (int) old("copy.{$section}.{$field}", $values[$section][$field] ?? 0)))
            ->filter()->unique();
        $media = Media::query()->whereIn('id', $mediaIds)->get()->keyBy('id');

        return view('admin.page-content', [
            'sections' => $sections,
            'values' => $values,
            'previews' => $media->map(fn (Media $item) => (new MediaResource($item))->resolve())->all(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $request->validate(PageCopy::rules());

        $settings = PageCopy::toSettings($request->all());

        DB::transaction(function () use ($settings) {
            foreach ($settings as $key => $value) {
                SiteSetting::write($key, $value);
            }
        });

        return redirect()->route('admin.page-content.edit')->with('status', 'Page content saved.');
    }
}
