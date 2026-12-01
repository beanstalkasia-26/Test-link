<?php

use App\Enums\ContentStatus;
use App\Models\Category;
use App\Models\Media;
use App\Models\Page;
use App\Models\PageSection;
use App\Models\Post;
use App\Sections\SectionRegistry;
use App\Services\MediaUploader;
use App\Support\ContentCache;
use Illuminate\Database\Migrations\Migration;

/**
 * The Impact menu follows its designs: the Impact page, Support the Cause, short stories and a case study.
 * Replaced sections are hidden, not deleted. Content that does not exist yet is marked SAMPLE.
 */
return new class extends Migration
{
    private const SampleCase = 'sample-case-study';

    public function up(): void
    {
        $this->impact();
        $this->support();
        $this->shortStories();
        $this->caseStudy();
        ContentCache::flush();
    }

    public function down(): void
    {
        // Change the sections back in the editors.
    }

    private function impact(): void
    {
        $sections = Page::query()->where('path', 'impact')->first()?->sections()->get() ?? collect();
        $all = ['more_label' => 'View All Impact Stories', 'more_url' => '/impact/stories'];

        foreach ($sections->where('type', 'media_cards') as $section) {
            $data = $section->data;
            if (! in_array($data['layout'] ?? null, ['tall_wide', 'story'], true)) {
                continue;
            }
            foreach ($data['items'] ?? [] as $i => $item) {
                $brochure = $data['layout'] === 'tall_wide' && $i === 1;
                $data['items'][$i] = array_merge($item, $brochure
                    ? ['more_label' => 'Download Placement Brochure', 'more_url' => '#enquiry:brochure'] : $all);
            }
            $section->update(['data' => array_merge($data, ['card_link_label' => 'Read', 'link_style' => 'arrow'])]);
        }
    }

    private function support(): void
    {
        $page = Page::query()->where('path', 'impact/support-the-cause')->first();
        $sections = $page?->sections()->get()->sortBy('sort_order')->values();
        // A fresh or test database has no such page; one already rebuilt is left alone.
        if (! $page || $sections->isEmpty() || $sections->contains('type', 'projects')) {
            return;
        }

        $update = fn (?PageSection $s, array $data) => $s?->update(['data' => array_merge($s->data, $data)]);
        $update($sections->firstWhere('type', 'page_hero'), ['eyebrow' => null, 'cta_label' => null, 'cta_url' => null]);
        $update($sections->firstWhere('type', 'intro'), ['icon' => null]);
        $update($sections->firstWhere('type', 'card_grid'), ['style' => 'banner']);

        $projects = $sections->where('type', 'image_text')->values();
        $goals = $sections->firstWhere('type', 'stat_cards');
        if ($projects->isNotEmpty()) {
            $items = $projects->map(function (PageSection $s, int $i) use ($goals): array {
                $item = ['title' => $s->data['heading'] ?? 'Project', 'anchor' => ['wim', 'iti', 'student-support'][$i] ?? "project-{$i}",
                    'image' => $s->data['image'] ?? null, 'body' => $s->data['body'] ?? null];
                // The first project's aims and goals get their own grids, as designed.
                if ($i === 0 && preg_match('/<p>([^<]*aims to:)<\/p>\s*<ul>(.*?)<\/ul>/su', (string) $item['body'], $found)) {
                    preg_match_all('/<li>(.*?)<\/li>/su', $found[2], $aims);
                    $icons = ['gear', 'bolt', 'code', 'building'];
                    $item['aims_heading'] = $found[1];
                    $item['aims'] = array_map(fn (string $text, int $a): array => [
                        'icon' => $icons[$a % 4], 'text' => html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5),
                    ], $aims[1], array_keys($aims[1]));
                    $item['body'] = str_replace($found[0], '', $item['body']);
                }
                if ($i === 0 && $goals) {
                    $item['goals_heading'] = 'The WiM Scholarship supports:';
                    $item['goals'] = array_map(fn (array $g, int $n): array => [
                        'icon' => ['factory', 'robot', 'lightbulb'][$n % 3], 'title' => $g['value'],
                        'text' => trim(($g['label'] ?? '').': '.($g['text'] ?? ''), ': '),
                    ], $goals->data['items'] ?? [], array_keys($goals->data['items'] ?? []));
                    $item['note'] = $goals->data['body'] ?? null;
                }

                return $item;
            })->all();

            $first = $projects->first();
            $first->replicate()->fill(['type' => 'projects', 'data' => ['list_label' => 'Projects', 'items' => $items], 'is_visible' => true])->save();
            $projects->each->update(['is_visible' => false]);
            $goals?->update(['is_visible' => false]);
        }

        if ($list = $sections->firstWhere('type', 'feature_list')) {
            $parts = preg_split('/(?<=\.)\s+(?=We also)/u', (string) ($list->data['body'] ?? ''), 2);
            $update($list, ['layout' => 'tiles', 'body' => $parts[0] ?: null, 'footer' => $parts[1] ?? null]);
        }

        $channels = $sections->last(fn (PageSection $s): bool => $s->type === 'intro');
        if ($channels && str_contains((string) ($channels->data['heading'] ?? ''), 'Giving Channels')) {
            $logo = function (string $file, string $name): ?int {
                $media = Media::query()->where('original_name', $file)->first()
                    ?? app(MediaUploader::class)->storePath(database_path('seeders/assets/logos/giving/'.$file), $file, ['alt' => $name.' logo'], sync: true);

                return $media->id;
            };
            preg_match('/<p>(.*?)<\/p>/su', (string) $channels->data['body'], $intro);
            $page->sections()->create(['type' => 'giving_channels', 'is_visible' => true, 'sort_order' => $channels->sort_order, 'data' => [
                'heading' => $channels->data['heading'], 'body' => isset($intro[0]) ? $intro[0].'<p>Let’s create meaningful impact together.</p>' : null,
                'contact_name' => 'SAMPLE – Contact name', 'contact_role' => 'Head of Partnerships',
                'contact_email' => 'corporate_partnerships@namtech.ac', 'cta_label' => 'Partner with us', 'cta_url' => '#enquiry:partnership',
                'channels' => [
                    ['name' => 'Give Discover', 'logo' => $logo('give-discover.png', 'Give Discover'), 'url' => null],
                    ['name' => 'Benevity Causes Portal', 'logo' => $logo('benevity.png', 'Benevity Causes Portal'), 'url' => null],
                ],
            ]]);
            $channels->update(['is_visible' => false]);
        }
    }

    /** Story text is split at its headings so the photo groups sit between the parts, as designed. */
    private function shortStories(): void
    {
        foreach (Post::query()->published()->where('type', 'story')->with('sections')->get() as $story) {
            $mosaic = $story->sections->firstWhere('type', 'image_mosaic');
            $carousel = $story->sections->firstWhere('type', 'image_carousel');
            if ($story->sections->contains('type', 'rich_text') || ! $mosaic || ! $carousel) {
                continue;
            }
            $parts = preg_split('/(?=<h2[\s>])/u', trim((string) $story->body), -1, PREG_SPLIT_NO_EMPTY);
            if (count($parts) < 2) {
                continue;
            }

            $text = array_map(function (string $html) use ($story): PageSection {
                preg_match('/^<h2[^>]*>(.*?)<\/h2>/su', $html, $heading);

                return $story->sections()->create(['type' => 'rich_text', 'is_visible' => true, 'sort_order' => 0, 'data' => [
                    'heading' => isset($heading[1]) ? html_entity_decode(strip_tags($heading[1]), ENT_QUOTES | ENT_HTML5) : null,
                    'body' => trim(str_replace($heading[0] ?? '', '', $html)),
                ]]);
            }, $parts);

            // Introduction, subheading, photo group, subheading, photo row, conclusion.
            $order = array_values(array_filter([
                $text[0] ?? null, $text[1] ?? null, $mosaic, ...array_slice($text, 2, max(0, count($text) - 3)),
                $carousel, count($text) > 2 ? end($text) : null,
            ]));
            foreach ($order as $position => $section) {
                $section->update(['sort_order' => $position]);
            }
            $story->forceFill(['body' => null])->save();
        }
    }

    private function caseStudy(): void
    {
        $photo = fn (string $name): ?int => Media::query()->where('original_name', "{$name}.jpg")->value('id');
        // Only where the site's photographs are present, which a fresh or test database lacks.
        if (! $photo('p039')) {
            return;
        }
        $category = Category::query()->firstOrCreate(['slug' => 'industry-case-studies'], ['name' => 'Industry Case Studies']);
        if (Post::query()->where('type', 'story')->where(fn ($q) => $q->where('slug', self::SampleCase)->orWhere('category_id', $category->id))->exists()) {
            return;
        }

        $story = new Post;
        $story->forceFill([
            'type' => 'story', 'slug' => self::SampleCase, 'category_id' => $category->id,
            'title' => 'SAMPLE – Case Study: Improving a Manufacturing Process',
            'excerpt' => 'SAMPLE – replace with a short summary of this case study in one or two lines.',
            'image_id' => $photo('p039'), 'noindex' => true, 'status' => ContentStatus::Published, 'published_at' => now()->subMinute(),
        ])->save();

        $images = fn (array $names): array => array_values(array_map(fn (int $id): array => ['image' => $id], array_filter(array_map($photo, $names))));
        $para = '<p>SAMPLE – replace with real content. Describe the situation, what the team did and what changed, in a few clear sentences.</p>';
        $sections = [
            ['page_hero', 'story-hero', ['image' => $photo('p039')]],
            ['image_mosaic', 'case-study-challenge', [
                'heading' => 'The Challenge', 'body' => 'SAMPLE – replace with a short description of the problem this project set out to solve.',
                'images' => $images(['p028', 'p139']), 'quote' => 'SAMPLE – replace with a real quote.',
                'quote_name' => 'SAMPLE – Name', 'quote_role' => 'SAMPLE – Role, Company',
            ]],
            ['unlock_gate', 'unlock', [
                'heading' => 'Unlock Full Case Study', 'body' => 'Share your details to read the approach and the solutions.',
                'cta_label' => 'Unlock Full Case Study',
            ]],
            ['image_text', 'case-study-approach', ['heading' => 'Our Approach', 'body' => $para, 'layout' => 'panel', 'image_position' => 'left', 'image' => $photo('p120')]],
            ['rich_text', 'case-study-solutions', ['heading' => 'Our Solutions', 'body' => $para]],
            ['image_mosaic', 'case-study-solution-photo', ['images' => $images(['p033'])]],
            ['rich_text', 'case-study-subheading', ['heading' => 'SAMPLE – Subheading', 'body' => $para.$para]],
            ['image_mosaic', 'case-study-gallery', ['images' => $images(['p033', 'p136', 'p127', 'p028'])]],
        ];
        foreach ($sections as $order => [$type, $anchor, $data]) {
            $story->sections()->create([
                'type' => $type, 'anchor' => $anchor, 'data' => SectionRegistry::normalize($type, $data), 'is_visible' => true, 'sort_order' => $order,
            ]);
        }
        $story->syncMediaUsage();
    }
};
