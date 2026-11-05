<?php

namespace App\Http\Controllers\Admin;

use App\Admin\AdminResource;
use App\Admin\AdminResources;
use App\Http\Controllers\Controller;
use App\Http\Resources\Admin\MediaResource;
use App\Models\Media;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ResourceController extends Controller
{
    public function index(string $resource): View
    {
        $definition = AdminResources::find($resource);
        $model = $definition::model();

        $items = $model::query()->ordered()->get()->map(fn (Model $record) => [
            'id' => $record->getKey(),
            'label' => $definition::label($record),
            'sublabel' => $definition::sublabel($record),
            'editUrl' => route('admin.resources.edit', [$resource, $record->getKey()]),
            'deleteUrl' => route('admin.resources.destroy', [$resource, $record->getKey()]),
        ])->all();

        return view('admin.resources.index', ['definition' => $definition, 'items' => $items]);
    }

    public function create(string $resource): View
    {
        $definition = AdminResources::find($resource);
        $model = $definition::model();

        return $this->form($definition, new $model);
    }

    public function store(Request $request, string $resource): RedirectResponse
    {
        $definition = AdminResources::find($resource);
        $model = $definition::model();
        $record = new $model;
        $data = $request->validate($definition::rules(null));

        DB::transaction(fn () => $definition::save($record, $data));

        return redirect()->route('admin.resources.index', $resource)->with('status', $definition::singular().' created.');
    }

    public function edit(string $resource, int $id): View
    {
        $definition = AdminResources::find($resource);

        return $this->form($definition, $definition::model()::query()->findOrFail($id));
    }

    public function update(Request $request, string $resource, int $id): RedirectResponse
    {
        $definition = AdminResources::find($resource);
        $record = $definition::model()::query()->findOrFail($id);
        $data = $request->validate($definition::rules($record));

        DB::transaction(fn () => $definition::save($record, $data));

        return redirect()->route('admin.resources.index', $resource)->with('status', $definition::singular().' saved.');
    }

    public function destroy(Request $request, string $resource, int $id): RedirectResponse|Response
    {
        $definition = AdminResources::find($resource);
        $definition::model()::query()->findOrFail($id)->delete();

        return $request->expectsJson()
            ? response()->noContent()
            : redirect()->route('admin.resources.index', $resource)->with('status', $definition::singular().' deleted.');
    }

    /**
     * @param  class-string<AdminResource>  $definition
     */
    private function form(string $definition, Model $record): View
    {
        $values = $definition::values($record);
        $mediaFields = collect($definition::fields())->where('type', 'media')->pluck('name');
        $ids = $mediaFields->map(fn (string $name) => (int) old($name, $values[$name] ?? 0))->filter();
        $media = Media::query()->whereIn('id', $ids)->get()->keyBy('id');

        return view('admin.resources.form', [
            'definition' => $definition,
            'record' => $record,
            'values' => $values,
            'previews' => $mediaFields->mapWithKeys(function (string $name) use ($media, $values) {
                $found = $media->get((int) old($name, $values[$name] ?? 0));

                return [$name => $found ? (new MediaResource($found))->resolve() : null];
            })->all(),
        ]);
    }
}
