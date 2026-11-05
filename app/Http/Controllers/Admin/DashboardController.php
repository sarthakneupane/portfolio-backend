<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ArticleStatus;
use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\Media;
use App\Models\Project;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        return view('admin.dashboard', [
            'counts' => [
                'Projects' => Project::count(),
                'Travel stories' => Article::where('type', 'travel')->count(),
                'Notes' => Article::where('type', 'note')->count(),
                'Media files' => Media::count(),
            ],
            'drafts' => Article::query()->where('status', ArticleStatus::Draft->value)->latest('updated_at')->limit(8)->get(),
        ]);
    }
}
