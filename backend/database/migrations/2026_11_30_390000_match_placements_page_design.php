<?php

use App\Models\Media;
use App\Models\Page;
use App\Models\PageSection;
use App\Support\ContentCache;
use Illuminate\Database\Migrations\Migration;

/**
 * The Placements page follows its design. Existing words and figures are kept; places the design fills that have
 * no real content yet are marked SAMPLE.
 */
return new class extends Migration
{
    private const Short = 'SAMPLE – replace with a short note about this point.';

    private const Intro = 'SAMPLE – replace with a short introduction for this section. Use two or three sentences that explain what visitors will find here.';

    public function up(): void
    {
        $page = Page::query()->where('path', 'placements')->first();
        // A fresh or test database has no such page.
        if (! $page) {
            return;
        }

        $sections = $page->sections()->get()->sortBy('sort_order')->values();
        $of = fn (string $type) => $sections->filter(fn (PageSection $s): bool => $s->type === $type)->values();
        $merge = fn (?PageSection $section, array $data) => $section?->update(['data' => array_merge($section->data, $data)]);

        $merge($of('page_hero')->first(), ['eyebrow' => null]);

        [$figures, $employers] = [$of('stat_cards')->get(0), $of('stat_cards')->get(1)];
        $merge($figures, ['layout' => 'dividers']);
        if ($employers) {
            $icons = ['people', 'building', 'handshake'];
            $merge($employers, [
                'layout' => 'panel', 'body' => self::Intro,
                'items' => array_map(fn (array $item, int $i): array => array_merge($item, [
                    'icon' => $icons[$i] ?? $item['icon'] ?? null,
                    'text' => ($item['text'] ?? null) ?: self::Short,
                ]), $employers->data['items'] ?? [], array_keys($employers->data['items'] ?? [])),
            ]);
        }

        $merge($of('post_list')->first(), ['layout' => 'features']);

        if ($trends = $of('placement_trends')->first()) {
            $items = array_map(function (array $item): array {
                $item['text'] = ($item['text'] ?? null) ?: 'SAMPLE – replace with a short note about placements for this program.';
                if (count($item['stats'] ?? []) === 3) {
                    array_unshift($item['stats'], ['value' => '30%', 'label' => 'SAMPLE – Batch size for 2023-25']);
                }

                return $item;
            }, $trends->data['items'] ?? []);
            $merge($trends, [
                'items' => $items, 'show_logos' => true,
                'logo_partners' => array_map(fn (string $slug): array => ['partner' => $slug],
                    ['amns-india', 'schneider-electric', 'cisco', 'micron', 'festo']),
            ]);
        }

        // The design shows recruiters speaking, in place of the wall of logos.
        if ($logos = $of('logo_strip')->first()) {
            $photos = Media::query()->whereIn('original_name', ['professional-tablet.jpg', 'faculty-portrait-placeholder.jpg'])->orderBy('id')->pluck('id')->values();
            $logos->update(['type' => 'testimonials', 'data' => [
                'layout' => 'photo_cards', 'heading' => $logos->data['heading'] ?? 'Hear From Recruiters Around the World', 'body' => self::Intro,
                'items' => array_map(fn (int $i): array => [
                    'name' => 'SAMPLE – Recruiter name', 'role' => 'SAMPLE – Role, company',
                    'quote' => 'SAMPLE – replace with a real recruiter quote about graduates of this program.',
                    'image' => $photos[$i % max(1, $photos->count())] ?? null,
                ], [0, 1, 2]),
            ]]);
        }

        $merge($of('contact_band')->first(), ['body' => 'SAMPLE – replace with a short invitation to contact the Career Development Team.', 'cta_label' => null, 'cta_url' => null]);

        ContentCache::flush();
    }

    public function down(): void
    {
        // Change the sections back in the page editor.
    }
};
