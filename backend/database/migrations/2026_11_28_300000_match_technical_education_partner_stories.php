<?php

use App\Models\Page;
use App\Support\ContentCache;
use Illuminate\Database\Migrations\Migration;

/**
 * School of Technical Education partnerships, as designed: the logo row in the design's order and four story
 * slides, centred, starting with Siemens. The highlight line is a marked sample until real figures are given.
 */
return new class extends Migration
{
    public function up(): void
    {
        $section = Page::query()->where('path', 'school-of-technical-education')->first()
            ?->sections()->where('type', 'partners_showcase')->first();
        if (! $section) {
            return;
        }

        $stories = ['siemens' => 8, 'abb' => 34, 'itees' => 598, 'icici-foundation' => 607];
        $logos = ['amns-india', 'schneider-electric', 'cisco', 'micron', 'festo', 'siemens', 'abb', 'itees', 'icici-foundation'];
        $slugs = fn (array $list): array => array_map(fn (string $slug): array => ['partner' => $slug], $list);

        $section->update(['data' => array_merge($section->data, [
            'stories_layout' => 'peek', 'story_highlight' => 'SAMPLE – Hiring 100+ students annually',
            'only' => $slugs(array_keys($stories)), 'logo_partners' => $slugs($logos),
            'story_images' => array_map(fn (string $slug, int $image): array => ['slug' => $slug, 'image' => $image], array_keys($stories), $stories),
        ])]);

        ContentCache::flush();
    }

    public function down(): void
    {
        // The earlier choices can be restored in the editor.
    }
};
