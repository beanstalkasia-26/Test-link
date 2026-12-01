<?php

use App\Models\MenuItem;
use App\Models\Page;
use App\Models\PageSection;
use App\Models\Redirect;
use App\Models\School;
use App\Support\ContentCache;
use Illuminate\Database\Migrations\Migration;

/**
 * The School of Technical Education gets its own page under Schools and Centers, laid out like the other schools
 * and starting from the content of its landing page. The landing page stays where it is.
 */
return new class extends Migration
{
    private const Landing = '/school-of-technical-education';

    private const SchoolPage = '/schools/school-of-technical-education';

    public function up(): void
    {
        $school = School::query()->where('slug', 'school-of-technical-education')->first();
        $page = Page::query()->where('path', 'school-of-technical-education')->first();
        // A fresh or test database has no such content; a page already built is left alone.
        if (! $school || ! $page || $school->sections()->exists()) {
            return;
        }

        $sections = $page->sections()->get()->sortBy('sort_order')->values();
        $first = fn (string $type) => $sections->first(fn (PageSection $s): bool => $s->type === $type);
        // Of the card rows on the landing page, one lists the labs and one the partnerships.
        $cards = $sections->filter(fn (PageSection $s): bool => $s->type === 'media_cards');
        $labs = $cards->first(fn (PageSection $s): bool => $s->is_visible);
        $partners = $cards->first(fn (PageSection $s): bool => in_array('Academic Partner', array_column($s->data['items'] ?? [], 'tag'), true));
        if (! $first('page_hero')) {
            return;
        }

        // The same order as the other school pages.
        $order = [
            $first('page_hero'), $first('intro'), $first('pillars'), $first('programs_tabs'), $first('video_feature'),
            $first('people'), $labs, $partners, $first('story_tabs'), $first('events_carousel'), $first('achievements'),
            $first('news_carousel'),
        ];

        foreach (array_values(array_filter($order)) as $position => $source) {
            $data = $source->data;
            if ($source->type === 'page_hero') {
                $data = array_merge($data, ['eyebrow' => 'Schools', 'title' => $school->name, 'cta_label' => 'Explore Programs']);
            }

            $school->sections()->create([
                'type' => $source->type, 'label' => $source->label, 'anchor' => $source->anchor,
                'data' => $data, 'is_visible' => true, 'sort_order' => $position,
            ]);
        }

        Redirect::query()->where('from_path', self::SchoolPage)->get()->each->delete();

        // Links listed under "Schools and Centers" open the school page; the top menu keeps the landing page.
        $parents = MenuItem::query()->where('label', 'Schools and Centers')->get();
        $footerMenus = MenuItem::query()->where('url', '/schools/school-of-sustainability')->whereNull('parent_id')->pluck('menu_id');
        MenuItem::query()->where('url', self::Landing)
            ->where(fn ($query) => $query->whereIn('parent_id', $parents->pluck('id'))
                ->orWhere(fn ($footer) => $footer->whereNull('parent_id')->whereIn('menu_id', $footerMenus)))
            ->get()->each->update(['url' => self::SchoolPage]);

        ContentCache::flush();
    }

    public function down(): void
    {
        // Remove the sections in the school editor and restore the redirect there if needed.
    }
};
