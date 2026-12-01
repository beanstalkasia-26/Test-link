<?php

use App\Models\Page;
use App\Models\Publication;
use App\Models\School;
use App\Support\ContentCache;
use Illuminate\Database\Migrations\Migration;

/**
 * Research and Publications follows its design: a plain heading and introduction above the filters, without the
 * banner photograph or the tab row. The research pages' section heading breaks into two lines.
 */
return new class extends Migration
{
    public function up(): void
    {
        $page = Page::query()->where('path', 'research-and-consultancy/publications')->first();
        $hero = $page?->sections()->where('type', 'page_hero')->first();
        $hero?->update(['data' => array_merge($hero->data, [
            'eyebrow' => null,
            'body' => 'SAMPLE – replace with a short introduction to NAMTECH’s research and publications, in two or three sentences that explain what visitors will find here and how they can use the filters below.',
        ])]);
        $page?->sections()->where('type', 'subnav')->get()->each->update(['is_visible' => false]);

        // The design shows a school beside each topic; only sample entries without one are given it.
        $school = School::query()->where('slug', 'school-of-manufacturing-technologies')->value('id');
        if ($school) {
            Publication::query()->whereNull('school_id')->where('title', 'like', 'SAMPLE%')->get()->each->update(['school_id' => $school]);
        }

        foreach (Page::query()->whereIn('path', ['research-and-consultancy', 'research-and-consultancy/research'])->get() as $research) {
            foreach ($research->sections()->where('type', 'card_grid')->get() as $section) {
                if (($section->data['heading'] ?? null) === 'Research & Publications @ NAMTECH') {
                    $section->update(['data' => array_merge($section->data, ['heading' => "Research & Publications\n@ NAMTECH"])]);
                }
            }
        }

        ContentCache::flush();
    }

    public function down(): void
    {
        // Show the tab row again, or change the text, in the page editor.
    }
};
