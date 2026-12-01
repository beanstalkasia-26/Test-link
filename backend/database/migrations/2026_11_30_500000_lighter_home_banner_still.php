<?php

use App\Models\Page;
use App\Support\ContentCache;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Storage;

/** The home banner's still picture, shown before the video, becomes a much smaller file. */
return new class extends Migration
{
    public function up(): void
    {
        $hero = Page::query()->whereIn('path', ['', '/', 'home'])->first()?->sections()->where('type', 'home_hero')->first();
        // Only the supplied picture is swapped; one chosen in the editor is left alone.
        if (! $hero || ($hero->data['slides'][0]['video_poster_url'] ?? null) !== '/storage/video/home-banner-poster.jpg') {
            return;
        }

        $disk = Storage::disk('public');
        $path = 'video/home-banner-poster.webp';
        $source = database_path('seeders/assets/video/home-banner-poster.webp');
        $disk->put($path, file_get_contents($source) ?: throw new RuntimeException('Missing banner picture'));
        // The web server must be able to read the file.
        @chmod($disk->path($path), 0644);

        $data = $hero->data;
        $data['slides'][0]['video_poster_url'] = '/storage/'.$path;
        $hero->update(['data' => $data]);

        ContentCache::flush();
    }

    public function down(): void
    {
        // Choose the earlier picture in the editor.
    }
};
