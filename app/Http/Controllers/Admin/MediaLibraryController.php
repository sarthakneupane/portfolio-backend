<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\MediaInUseException;
use App\Http\Controllers\Controller;
use App\Models\Media;
use App\Services\Media\MediaStore;
use App\Services\Media\MediaUsage;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\File;
use Illuminate\View\View;
use UnexpectedValueException;

/**
 * Server-rendered media library and the picker page that form fields open in a dialog.
 */
class MediaLibraryController extends Controller
{
    public function index(Request $request, MediaUsage $usage): View
    {
        $search = $request->string('search')->trim()->value();
        $selected = $request->integer('selected') ? Media::query()->find($request->integer('selected')) : null;

        return view('admin.media.index', [
            'items' => Media::query()->library($search)->paginate(24)->withQueryString(),
            'search' => $search,
            'selected' => $selected,
            'usages' => $selected ? $usage->find($selected) : [],
        ]);
    }

    public function picker(Request $request): View
    {
        $search = $request->string('search')->trim()->value();
        $type = $request->input('type') === 'image' ? 'image' : null;

        return view('admin.media.picker', [
            'items' => Media::query()->library($search, $type)->paginate(24)->withQueryString(),
            'search' => $search,
            'type' => $type,
        ]);
    }

    public function store(Request $request, MediaStore $store): RedirectResponse
    {
        $request->validate([
            'files' => ['required', 'array', 'min:1', 'max:20'],
            'files.*' => ['required', File::types(config('portfolio.media.extensions'))->max(config('portfolio.media.max_upload_kb'))],
        ], [
            'files.required' => 'Nothing was uploaded. The file is probably larger than the server allows.',
            'files.*.uploaded' => 'The upload failed. The file is probably larger than the server allows.',
        ]);

        $count = 0;

        try {
            foreach ($request->file('files') as $file) {
                $store->store($file);
                $count++;
            }
        } catch (UnexpectedValueException $exception) {
            return back()->withErrors(['files' => $exception->getMessage()]);
        }

        return back()->with('status', $count === 1 ? 'File uploaded.' : "{$count} files uploaded.");
    }

    public function update(Request $request, Media $media): RedirectResponse
    {
        $media->update($request->validate(['alt' => ['nullable', 'string', 'max:255']]));

        return redirect()->route('admin.media.index', ['selected' => $media->id])->with('status', 'Alt text saved.');
    }

    public function destroy(Media $media, MediaStore $store): RedirectResponse
    {
        try {
            $store->delete($media);
        } catch (MediaInUseException $exception) {
            return redirect()->route('admin.media.index', ['selected' => $media->id])
                ->with('in_use', $exception->usages)
                ->with('error', $exception->getMessage());
        }

        return redirect()->route('admin.media.index')->with('status', 'File deleted.');
    }
}
