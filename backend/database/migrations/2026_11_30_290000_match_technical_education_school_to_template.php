<?php

use App\Models\Media;
use App\Models\Page;
use App\Models\School;
use App\Support\ContentCache;
use Illuminate\Database\Migrations\Migration;

/**
 * The School of Technical Education page follows the school landing page template: its sections, their order and
 * the template's headings. Where there is no real content yet, the text is marked SAMPLE.
 */
return new class extends Migration
{
    public function up(): void
    {
        $school = School::query()->where('slug', 'school-of-technical-education')->first();
        $page = Page::query()->where('path', 'school-of-technical-education')->first();
        $sections = $school?->sections()->get()->sortBy('sort_order')->values();
        // A fresh or test database has no such page.
        if (! $page || ! $sections || $sections->isEmpty()) {
            return;
        }

        $find = fn (string $type, ?string $layout = null) => $sections->first(fn ($s): bool => $s->type === $type
            && ($layout === null || ($s->data['layout'] ?? null) === $layout));
        $merge = function (?object $section, array $data): void {
            $section?->update(['data' => array_merge($section->data, $data)]);
        };

        $hero = $find('page_hero');
        $headline = $page->sections()->where('type', 'page_hero')->first()?->data['title'] ?? null;
        $merge($hero, array_filter(['title' => $headline]) + ['eyebrow' => null, 'secondary_label' => null, 'secondary_url' => null]);

        $merge($find('intro'), ['align' => 'split', 'icon' => 'graduation', 'heading' => 'About the '.$school->name]);
        $merge($find('programs_tabs'), ['eyebrow' => 'All Programs', 'heading' => 'Explore all programs at '.$school->name]);
        $merge($find('people'), ['heading' => 'Learn From the Best']);
        $merge($find('media_cards', 'labs'), [
            'eyebrow' => 'Labs & Infrastructure', 'heading' => 'Living Labs', 'cta_label' => 'Explore Labs', 'cta_url' => '/academics/labs-and-infrastructure',
        ]);

        // The partnership block of the template is the logo row with partner stories, as on the landing page.
        $showcase = $page->sections()->where('type', 'partners_showcase')->first();
        $cards = $find('media_cards', 'partners');
        if ($showcase && $cards) {
            $cards->update(['type' => 'partners_showcase', 'data' => array_merge($showcase->data, [
                'eyebrow' => 'Industry & Academic Partnerships', 'heading' => 'We partner with the best',
                'body' => 'Our partnerships bring global expertise into the classroom. It integrates cutting-edge research, advanced technologies, and real industry practices into the learning experience.',
            ])]);
        }

        $photos = Media::query()->whereIn('original_name', ['partnership-p105.webp', 'partnership-p104.webp', 'partnership-p079.webp', 'partnership-p035.webp'])
            ->orderBy('id')->pluck('id')->values();

        $story = fn (int $i): array => [
            'title' => 'SAMPLE – Project title', 'subtitle' => 'SAMPLE – Project subtitle',
            'text' => 'SAMPLE – replace with a short summary of this project or program.',
            'image' => $photos[$i % max(1, $photos->count())] ?? null, 'link_url' => '/impact/stories',
        ];
        $merge($find('story_tabs'), [
            'heading' => 'Training & Development', 'card_link_label' => 'Read story',
            'body' => 'SAMPLE – replace with a short introduction to the School’s research and corporate training.',
            'tabs' => [
                ['label' => 'Research', 'cards' => [$story(0), $story(1)]],
                ['label' => 'Corporate training', 'cards' => [$story(2), $story(3)]],
            ],
        ]);
        $merge($find('events_carousel'), ['cta_label' => 'View all events', 'cta_url' => '/events']);
        $merge($find('video_feature'), ['framing' => 'full', 'flip_image' => true]);
        $merge($find('achievements'), ['heading' => 'Awards & Achievements']);

        if (! $find('media_cards', 'centers')) {
            $centres = $school->sections()->create(['type' => 'media_cards', 'is_visible' => true, 'sort_order' => 0, 'data' => [
                'layout' => 'centers', 'eyebrow' => 'Our Centers', 'heading' => 'Discover the centers driving innovation',
                'body' => 'SAMPLE – replace with a short introduction to the centers connected with this School.', 'card_link_label' => 'View',
                'items' => array_map(fn (int $i): array => [
                    'title' => "SAMPLE – Center {$i}", 'body' => 'SAMPLE – replace with a short description of this center and what students do there.',
                    'image' => $photos[($i - 1) % max(1, $photos->count())] ?? null, 'link_url' => '/schools',
                ], [1, 2, 3]),
            ]]);

            // It follows the programs.
            $ordered = $school->sections()->get()->reject(fn ($s): bool => $s->id === $centres->id)->sortBy('sort_order')->values()->all();
            $after = collect($ordered)->search(fn ($s): bool => $s->type === 'programs_tabs');
            array_splice($ordered, $after === false ? count($ordered) : $after + 1, 0, [$centres]);
            foreach ($ordered as $position => $section) {
                $section->update(['sort_order' => $position]);
            }
        }

        ContentCache::flush();
    }

    public function down(): void
    {
        // Change the sections back in the school editor.
    }
};
