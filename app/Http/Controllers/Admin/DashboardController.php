<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ArticleStatus;
use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\ContactMessage;
use App\Models\CreativeItem;
use App\Models\Media;
use App\Models\Project;
use App\Models\TravelPhoto;
use Illuminate\View\View;

class DashboardController extends Controller
{
    private const MESSAGE_DAYS = 30;

    public function __invoke(): View
    {
        $start = now()->subDays(self::MESSAGE_DAYS - 1)->startOfDay();

        $perDay = ContactMessage::query()->where('created_at', '>=', $start)->pluck('created_at')
            ->countBy(fn ($createdAt) => $createdAt->format('Y-m-d'));

        $messagesPerDay = collect(range(0, self::MESSAGE_DAYS - 1))->map(function (int $offset) use ($start, $perDay) {
            $day = $start->copy()->addDays($offset);

            return ['label' => $day->format('M j'), 'value' => (int) ($perDay[$day->format('Y-m-d')] ?? 0)];
        })->all();

        $statusCounts = Article::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('admin.dashboard', [
            'counts' => [
                'Projects' => Project::count(),
                'Travel stories' => Article::where('type', 'travel')->count(),
                'Notes' => Article::where('type', 'note')->count(),
                'Media files' => Media::count(),
            ],
            'unreadMessages' => ContactMessage::unread()->count(),
            'totalMessages' => ContactMessage::count(),
            'messagesPerDay' => $messagesPerDay,
            'messageDays' => self::MESSAGE_DAYS,
            'contentBreakdown' => [
                'Projects' => Project::count(),
                'Travel stories' => Article::where('type', 'travel')->count(),
                'Notes' => Article::where('type', 'note')->count(),
                'Creative work' => CreativeItem::count(),
                'Travel photos' => TravelPhoto::count(),
                'Media files' => Media::count(),
            ],
            'articleStatus' => [
                'Published' => (int) ($statusCounts[ArticleStatus::Published->value] ?? 0),
                'Draft' => (int) ($statusCounts[ArticleStatus::Draft->value] ?? 0),
                'Hidden' => (int) ($statusCounts[ArticleStatus::Hidden->value] ?? 0),
            ],
            'recentMessages' => ContactMessage::latest()->limit(5)->get(),
            'drafts' => Article::query()->where('status', ArticleStatus::Draft->value)->latest('updated_at')->limit(8)->get(),
        ]);
    }
}
