<?php

use App\Models\MenuItem;
use App\Models\Page;
use App\Models\PageSection;
use App\Support\ContentCache;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * MET Platform is listed under About Us, after "About Us", in the main menu and in the row of tabs on every
 * About page, and the MET Platform page carries the same tabs.
 */
return new class extends Migration
{
    private const Url = '/met-platform';

    public function up(): void
    {
        $page = Page::query()->where('path', 'met-platform')->first();
        // A fresh or test database has no such page.
        if (! $page) {
            return;
        }

        DB::transaction(function () use ($page): void {
            foreach (MenuItem::query()->where('url', '/about')->whereNotNull('parent_id')->get() as $about) {
                $siblings = MenuItem::query()->where('parent_id', $about->parent_id);
                if ((clone $siblings)->where('url', self::Url)->exists()) {
                    continue;
                }
                (clone $siblings)->where('sort_order', '>', $about->sort_order)->get()
                    ->each(fn (MenuItem $item) => $item->update(['sort_order' => $item->sort_order + 1]));
                MenuItem::query()->create([
                    'menu_id' => $about->menu_id, 'parent_id' => $about->parent_id, 'label' => 'MET Platform', 'url' => self::Url,
                    'is_visible' => true, 'opens_in_new_tab' => false, 'sort_order' => $about->sort_order + 1,
                ]);
            }

            $tabs = null;
            foreach (PageSection::query()->where('type', 'subnav')->get() as $section) {
                $items = $section->data['items'] ?? [];
                $urls = array_column($items, 'url');
                if (! in_array('/about/board-of-directors', $urls, true)) {
                    continue;
                }
                if (! in_array(self::Url, $urls, true)) {
                    array_splice($items, 1, 0, [['url' => self::Url, 'label' => 'MET Platform']]);
                    $section->update(['data' => array_merge($section->data, ['items' => $items])]);
                }
                $tabs ??= $section->data;
            }

            if ($tabs && ! $page->sections()->where('type', 'subnav')->exists()) {
                $hero = $page->sections()->where('type', 'page_hero')->first();
                $at = $hero ? $hero->sort_order + 1 : 0;
                $page->sections()->where('sort_order', '>=', $at)->get()
                    ->each(fn (PageSection $s) => $s->update(['sort_order' => $s->sort_order + 1]));
                $page->sections()->create(['type' => 'subnav', 'data' => $tabs, 'is_visible' => true, 'sort_order' => $at]);
            }
        });

        ContentCache::flush();
    }

    public function down(): void
    {
        // The menu item and tab can be removed in the editor.
    }
};
