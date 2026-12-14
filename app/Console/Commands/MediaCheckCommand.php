<?php

namespace App\Console\Commands;

use App\Models\Media;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

#[Signature('media:check')]
#[Description('Diagnose why media images do not load (APP_URL, storage link, missing files).')]
class MediaCheckCommand extends Command
{
    public function handle(): int
    {
        $disk = (string) config('portfolio.media.disk');
        $link = public_path('storage');

        $this->components->twoColumnDetail('APP_URL', (string) config('app.url'));
        $this->components->twoColumnDetail('Media disk', $disk);
        $this->components->twoColumnDetail('Disk root', (string) config("filesystems.disks.{$disk}.root"));
        $this->components->twoColumnDetail('Disk url', (string) config("filesystems.disks.{$disk}.url"));
        $this->components->twoColumnDetail('public/storage link', is_link($link) ? 'ok → '.readlink($link) : (is_dir($link) ? 'real folder (not a link)' : 'MISSING — run php artisan storage:link'));
        $this->components->twoColumnDetail('PHP gd / intl / fileinfo', implode(' / ', array_map(fn (string $ext) => extension_loaded($ext) ? 'yes' : 'NO', ['gd', 'intl', 'fileinfo'])));

        $missing = 0;
        $total = 0;

        foreach (Media::query()->get() as $media) {
            $total++;
            $paths = [$media->path, ...array_column($media->variants ?? [], 'path')];
            $absent = array_values(array_filter($paths, fn (string $path) => ! Storage::disk($media->disk)->exists($path)));

            if ($absent !== []) {
                $missing++;
                $this->warn("#{$media->id} {$media->original_name}: missing ".implode(', ', $absent));
            }
        }

        $first = Media::query()->first();

        if ($first) {
            $this->components->twoColumnDetail('Sample image URL', $first->url('thumb'));
        }

        $this->newLine();
        $missing === 0
            ? $this->components->info("All files for {$total} media rows exist on disk.")
            : $this->components->error("{$missing} of {$total} media rows have files missing on this server (re-upload them or copy storage/app/public).");

        return $missing === 0 ? self::SUCCESS : self::FAILURE;
    }
}
