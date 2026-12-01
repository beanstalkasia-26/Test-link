<?php

use App\Models\Media;
use App\Models\Page;
use App\Models\PageSection;
use App\Support\ContentCache;
use Illuminate\Database\Migrations\Migration;

/**
 * Life @ NAMTECH follows its design. Places the design fills that have no real content yet are marked SAMPLE; the
 * photo mosaic, which the design does not have, is hidden rather than deleted.
 */
return new class extends Migration
{
    private const Para = 'SAMPLE – replace with a short description of this part of campus life. Explain what students find here, how they use it day to day and what makes it useful to them.';

    // Tab name and the campus photographs its cards start with.
    private const Tabs = [
        'Campus' => ['campus-commons', 'campus-atrium-garden', 'campus-building-exterior'],
        'Housing, Health and Services' => ['campus-dining-hall', 'campus-commons', 'campus-atrium-garden'],
        'Transport and Accessibility' => ['campus-building-exterior', 'campus-atrium-garden', 'campus-commons'],
        'Student Clubs' => ['blueprint-experiential-learning-cobots', 'labs-robotics-quadruped-demo', 'campus-classroom'],
        'Sports' => ['campus-atrium-garden', 'campus-building-exterior', 'campus-commons'],
    ];

    public function up(): void
    {
        $page = Page::query()->where('path', 'life-at-namtech')->first();
        $sections = $page?->sections()->get()->sortBy('sort_order')->values();
        // A fresh or test database has no such page.
        if (! $page || $sections->isEmpty()) {
            return;
        }

        $first = fn (string $type) => $sections->first(fn (PageSection $s): bool => $s->type === $type);
        $photo = fn (string $name): ?int => Media::query()->where('original_name', "{$name}.webp")->value('id');
        $merge = fn (?PageSection $section, array $data) => $section?->update(['data' => array_merge($section->data, $data)]);

        $merge($first('page_hero'), ['eyebrow' => null, 'title' => 'Life @ NAMTECH']);

        $tabs = $first('tabs');
        $merge($tabs, [
            'layout' => 'campus', 'heading' => 'What You’ll Find On NAMTECH Campus',
            'body' => 'SAMPLE – replace with a short introduction to the campus, in two or three sentences.',
            'tabs' => array_map(fn (string $label, array $photos): array => [
                'label' => $label,
                'body' => '<p>'.self::Para.'</p><p>'.self::Para.'</p>',
                'cards' => array_map(fn (string $name, int $i): array => [
                    'image' => $photo($name), 'title' => 'SAMPLE – Place or activity '.($i + 1),
                    'text' => 'SAMPLE – replace with a short description of this place or activity and what students do there.',
                    'name' => 'SAMPLE – Student name', 'role' => 'SAMPLE – Program and class',
                    'quote' => 'SAMPLE – replace with a student’s own words.',
                ], $photos, array_keys($photos)),
            ], array_keys(self::Tabs), array_values(self::Tabs)),
        ]);

        $first('image_mosaic')?->update(['is_visible' => false]);

        $cta = $first('cta_band');
        $merge($cta, ['layout' => 'photo', 'image' => $photo('campus-building-exterior')]);

        // The full-width message with the heading that the banner used to carry.
        if (! $first('video_feature')) {
            $video = $page->sections()->create(['type' => 'video_feature', 'is_visible' => true, 'sort_order' => 0, 'data' => [
                'layout' => 'overlay', 'framing' => 'full', 'heading' => 'A day in the life of a NAMTECH Student',
                'body' => 'SAMPLE – replace with a short account of a typical day for a NAMTECH student, from classes and labs to clubs and time on campus.',
                'image' => $photo('sustainability-circular-lab'), 'video_url' => null,
            ]]);

            // It follows the banner.
            $ordered = $page->sections()->get()->reject(fn ($s): bool => $s->id === $video->id)->sortBy('sort_order')->values()->all();
            array_splice($ordered, 1, 0, [$video]);
            foreach ($ordered as $position => $section) {
                $section->update(['sort_order' => $position]);
            }
        }

        ContentCache::flush();
    }

    public function down(): void
    {
        // Change the sections back in the page editor.
    }
};
