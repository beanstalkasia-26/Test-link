<?php

use App\Models\Page;
use App\Support\ContentCache;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Storage;

/**
 * The home banner plays the client's video in place of its picture. The compressed files are copied to the
 * public uploads folder; the picture is kept and returns if the video link is removed in the editor.
 */
return new class extends Migration
{
    private const Files = [
        'video_url' => 'home-banner.mp4',
        'video_mobile_url' => 'home-banner-mobile.mp4',
        'video_poster_url' => 'home-banner-poster.jpg',
    ];

    public function up(): void
    {
        $hero = Page::query()->whereIn('path', ['', '/', 'home'])->first()?->sections()->where('type', 'home_hero')->first();
        // A fresh or test database has no home page to change.
        if (! $hero || empty($hero->data['slides'])) {
            return;
        }

        $disk = Storage::disk('public');
        $links = [];
        foreach (self::Files as $field => $file) {
            $path = 'video/'.$file;
            $source = database_path('seeders/assets/video/'.$file);
            $stream = fopen($source, 'rb') ?: throw new RuntimeException('Missing banner file '.$file);
            $disk->put($path, $stream);
            if (is_resource($stream)) {
                fclose($stream);
            }
            // The web server must be able to read both the folder and the file.
            @chmod($disk->path('video'), 0755);
            @chmod($disk->path($path), 0644);
            $links[$field] = '/storage/'.$path;
        }

        $data = $hero->data;
        $data['slides'][0] = array_merge($data['slides'][0], $links);
        $hero->update(['data' => $data]);

        ContentCache::flush();
    }

    public function down(): void
    {
        // Remove the video link in the editor to show the picture again.
    }
};
