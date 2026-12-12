<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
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
        return view('admin.page-content', [
            'sections' => PageCopy::sections(),
            'values' => PageCopy::formValues(SiteSetting::allValues()),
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
