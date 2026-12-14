<?php

namespace App\Http\Controllers\Admin;

use App\Admin\AdminResource;
use App\Admin\AdminResources;
use App\Http\Controllers\Controller;
use App\Http\Resources\Admin\MediaResource;
use App\Models\Media;
use App\Support\GalleryField;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ResourceController extends Controller
{
    public function index(Request $request, string $resource): View
    {
        $definition = AdminResources::find($resource);
        $model = $definition::model();
        $usesModal = $definition::usesModal();

        $records = $model::query()->ordered()->get();

        $items = $records->map(fn (Model $record) => [
            'id' => $record->getKey(),
            'label' => $definition::label($record),
            'sublabel' => $definition::sublabel($record),
            'editUrl' => route('admin.resources.edit', [$resource, $record->getKey()]),
            'editModal' => $usesModal ? "resource-modal-edit-{$record->getKey()}" : null,
            'deleteUrl' => route('admin.resources.destroy', [$resource, $record->getKey()]),
        ])->all();

        // The dialog to open on load: the one whose save just failed validation, or a deep link (?open=create|edit-ID).
        $openModal = $usesModal ? (old('_modal') ?? $request->query('open')) : null;

        $forms = [];

        if ($usesModal) {
            $forms[] = $this->modalForm($definition, new $model, 'create', $openModal);

            foreach ($records as $record) {
                $forms[] = $this->modalForm($definition, $record, 'edit-'.$record->getKey(), $openModal);
            }
        }

        return view('admin.resources.index', [
            'definition' => $definition,
            'items' => $items,
            'forms' => $forms,
            'openModal' => $openModal,
        ]);
    }

    public function create(string $resource): View|RedirectResponse
    {
        $definition = AdminResources::find($resource);

        if ($definition::usesModal()) {
            return redirect()->route('admin.resources.index', ['resource' => $resource, 'open' => 'create']);
        }

        $model = $definition::model();

        return $this->page($definition, new $model);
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

    public function edit(string $resource, int $id): View|RedirectResponse
    {
        $definition = AdminResources::find($resource);
        $record = $definition::model()::query()->findOrFail($id);

        if ($definition::usesModal()) {
            return redirect()->route('admin.resources.index', ['resource' => $resource, 'open' => "edit-{$id}"]);
        }

        return $this->page($definition, $record);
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
     * Everything one dialog form needs. Only the form that was just submitted shows old input and errors.
     *
     * @param  class-string<AdminResource>  $definition
     * @return array<string, mixed>
     */
    private function modalForm(string $definition, Model $record, string $modalKey, ?string $openModal): array
    {
        $useOld = $openModal === $modalKey && old('_modal') === $modalKey;

        return [
            'id' => "resource-modal-{$modalKey}",
            'key' => $modalKey,
            'record' => $record,
            'useOld' => $useOld,
            'heading' => ($record->exists ? 'Edit ' : 'New ').strtolower($definition::singular()),
            'action' => $record->exists
                ? route('admin.resources.update', [$definition::key(), $record->getKey()])
                : route('admin.resources.store', $definition::key()),
            ...$this->formContext($definition, $record, $useOld),
        ];
    }

    /**
     * @param  class-string<AdminResource>  $definition
     */
    private function page(string $definition, Model $record): View
    {
        return view('admin.resources.form', [
            'definition' => $definition,
            'record' => $record,
            ...$this->formContext($definition, $record, true),
        ]);
    }

    /**
     * Field values and media previews, optionally overlaid with the old input of a failed submit.
     *
     * @param  class-string<AdminResource>  $definition
     * @return array{values: array<string, mixed>, previews: array<string, mixed>}
     */
    private function formContext(string $definition, Model $record, bool $useOld): array
    {
        $values = $definition::values($record);
        $current = fn (string $name, mixed $default) => $useOld ? old($name, $default) : $default;
        $fields = collect($definition::fields());
        $mediaFields = $fields->where('type', 'media')->pluck('name');
        $galleryFields = $fields->where('type', 'gallery')->pluck('name');
        $ids = $mediaFields->map(fn (string $name) => (int) $current($name, $values[$name] ?? 0))->filter();
        $media = Media::query()->whereIn('id', $ids)->get()->keyBy('id');

        $previews = $mediaFields->mapWithKeys(function (string $name) use ($media, $values, $current) {
            $found = $media->get((int) $current($name, $values[$name] ?? 0));

            return [$name => $found ? (new MediaResource($found))->resolve() : null];
        })->all();

        foreach ($galleryFields as $name) {
            $previews[$name] = GalleryField::previews(GalleryField::parse($current($name, $values[$name] ?? [])));
        }

        return ['values' => $values, 'previews' => $previews];
    }
}
