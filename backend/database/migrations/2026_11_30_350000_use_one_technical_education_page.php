<?php

use App\Models\MenuItem;
use App\Models\Page;
use App\Models\Redirect;
use App\Models\School;
use App\Support\ContentCache;
use Illuminate\Database\Migrations\Migration;

/**
 * Both "School of Technical Education" links open one page, the school page. It takes over the new faculty heading
 * and the ITEES cards from the earlier landing page, whose address now forwards to it. Outreach and iPTP stay.
 */
return new class extends Migration
{
    private const Landing = '/school-of-technical-education';

    private const SchoolPage = '/schools/school-of-technical-education';

    public function up(): void
    {
        $school = School::query()->where('slug', 'school-of-technical-education')->first();
        $page = Page::query()->where('path', 'school-of-technical-education')->first();
        // A fresh or test database, or a copy without the school page, keeps the landing page.
        if (! $school || ! $page || ! $school->sections()->exists()) {
            return;
        }

        $school->sections()->where('type', 'people')->get()->each(fn ($section) => $section->update([
            'data' => array_merge($section->data, ['heading' => 'The Minds Behind Tomorrow’s Makers']),
        ]));

        $heading = 'ITE Education Services (ITEES), Singapore';
        $cards = $page->sections()->where('type', 'media_cards')->get()
            ->first(fn ($section): bool => ($section->data['heading'] ?? null) === $heading);
        $present = $school->sections()->get()->contains(fn ($section): bool => ($section->data['heading'] ?? null) === $heading);

        if ($cards && ! $present) {
            $added = $school->sections()->create(['type' => $cards->type, 'data' => $cards->data, 'is_visible' => true, 'sort_order' => 0]);

            // It follows the partnerships.
            $ordered = $school->sections()->get()->reject(fn ($s): bool => $s->id === $added->id)->sortBy('sort_order')->values()->all();
            $after = collect($ordered)->search(fn ($s): bool => $s->type === 'partners_showcase');
            array_splice($ordered, $after === false ? count($ordered) : $after + 1, 0, [$added]);
            foreach ($ordered as $position => $section) {
                $section->update(['sort_order' => $position]);
            }
        }

        MenuItem::query()->where('url', self::Landing)->get()->each->update(['url' => self::SchoolPage]);
        Redirect::record(self::Landing, self::SchoolPage);

        ContentCache::flush();
    }

    public function down(): void
    {
        // Remove the redirect in the editor and point the menu links back.
    }
};
