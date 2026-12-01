<?php

use App\Models\Media;
use App\Models\Page;
use App\Support\ContentCache;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Adds the third stacked photo panel (Our Mission) after Our Purpose and Our Vision on the About page. */
return new class extends Migration
{
    public function up(): void
    {
        $page = Page::query()->where('path', 'about')->first();
        if (! $page) {
            return;
        }

        $panels = $page->sections()->where('type', 'image_statement')->get();
        $last = $panels->sortBy('sort_order')->last();
        if (! $last || $panels->contains(fn ($section) => ($section->data['eyebrow'] ?? null) === 'Our Mission')) {
            return;
        }

        $image = Media::query()->where('alt', 'Mentor reviewing project work with two students at a shared table')->value('id')
            ?? $panels->first()->data['image'] ?? null;

        DB::transaction(function () use ($page, $last, $image): void {
            $page->sections()->where('sort_order', '>', $last->sort_order)->increment('sort_order');
            $page->sections()->create([
                'type' => 'image_statement',
                'is_visible' => true,
                'sort_order' => $last->sort_order + 1,
                'data' => [
                    'eyebrow' => 'Our Mission',
                    'heading' => 'SAMPLE – A headline for our mission',
                    'body' => 'SAMPLE – Short supporting copy that will be replaced with the approved mission statement.',
                    'image' => $image,
                    'position' => 'right',
                ],
            ]);
        });

        ContentCache::flush();
    }

    public function down(): void
    {
        // Content edits are not reversed; the panel can be hidden or removed in the CMS.
    }
};
