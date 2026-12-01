<?php

use App\Models\Media;
use App\Models\Partner;
use App\Models\School;
use App\Support\ContentCache;
use Illuminate\Database\Migrations\Migration;

/**
 * School pages follow the school design for their centres and partnerships. Each school keeps its own words; the
 * sections they replace are hidden, not deleted. Cards without real content are marked SAMPLE.
 */
return new class extends Migration
{
    private const Heading = "We partner with\nthe best";

    private const Highlight = 'SAMPLE – Hiring 100+ students annually';

    private const General = ['amns-india', 'schneider-electric', 'cisco', 'micron', 'festo', 'siemens'];

    // Logos each school adds ahead of the general row.
    private const Own = [
        'school-of-sustainability' => ['ntpc', 'kpmg-in-india', 'iit-roorkee'],
        'school-of-manufacturing-design-ai' => ['amdec', 'lt-heavy-engineering'],
        'school-of-robotics' => [],
    ];

    // Photographs already on the site, used in turn on the story cards.
    private const Photos = ['partnership-p035.webp', 'partnership-p105.webp', 'partnership-p079.webp', 'partnership-p104.webp'];

    public function up(): void
    {
        $this->partnerships();
        $this->centres();
        ContentCache::flush();
    }

    public function down(): void
    {
        // Show the earlier sections again in the school editor and hide these.
    }

    private function partnerships(): void
    {
        $known = Partner::query()->published()->pluck('slug')->all();
        $photos = Media::query()->whereIn('original_name', self::Photos)->orderBy('id')->pluck('id')->values();

        foreach (self::Own as $slug => $own) {
            $school = School::query()->where('slug', $slug)->first();
            $cards = $school?->sections()->where('type', 'media_cards')->get()
                ->first(fn ($s): bool => $s->is_visible && ($s->data['layout'] ?? null) === 'partners');
            if (! $cards || ! $known) {
                continue;
            }

            $stories = collect($cards->data['items'] ?? [])->values()->map(fn (array $item, int $i): array => [
                'name' => $item['title'], 'summary' => $item['body'] ?? null,
                'image' => $photos[$i % max(1, $photos->count())] ?? null, 'url' => $item['link_url'] ?? null,
            ])->all();
            if (count($stories) < 2) {
                $stories[] = [
                    'name' => 'SAMPLE – Partner name', 'summary' => 'SAMPLE – replace with a short description of this partnership and what students gain from it.',
                    'image' => $photos[1] ?? null, 'url' => null,
                ];
            }
            $logos = array_values(array_intersect([...$own, ...self::General], $known));

            $school->sections()->create([
                'type' => 'partners_showcase', 'is_visible' => true, 'sort_order' => $cards->sort_order,
                'data' => [
                    'eyebrow' => 'Industry & Academic Partnerships', 'heading' => self::Heading, 'body' => $cards->data['body'] ?? null,
                    'cta_label' => 'Partnerships at NAMTECH', 'cta_url' => '/partnerships',
                    'logo_partners' => array_map(fn (string $p): array => ['partner' => $p], $logos),
                    'show_stories' => true, 'hide_logos' => false, 'stories_layout' => 'start', 'custom_stories' => $stories,
                    'story_link_label' => 'Read story', 'story_highlight' => self::Highlight,
                    'stories_cta_label' => 'Read all stories', 'stories_cta_url' => '/partnerships',
                ],
            ]);
            $cards->update(['is_visible' => false]);
        }

        // The two schools that already have this block take the same arrangement.
        foreach (School::query()->whereIn('slug', ['school-of-technical-education', 'school-of-manufacturing-technologies'])->get() as $school) {
            foreach ($school->sections()->where('type', 'partners_showcase')->get() as $section) {
                $section->update(['data' => array_merge($section->data, ['stories_layout' => 'start', 'heading' => self::Heading])]);
            }
        }
    }

    private function centres(): void
    {
        $ntpc = Partner::query()->where('slug', 'ntpc')->value('logo_id');
        $joint = '/centres/experiential-learning-center-for-sustainable-energy-circularity';

        // The sustainability centre moves into the sliding centre cards.
        $school = School::query()->where('slug', 'school-of-sustainability')->first();
        $old = $school?->sections()->where('type', 'image_text')->get()
            ->first(fn ($s): bool => $s->is_visible && ($s->data['cta_url'] ?? null) === $joint);
        $intro = School::query()->where('slug', 'school-of-manufacturing-technologies')->first()
            ?->sections()->where('type', 'media_cards')->get()->first(fn ($s): bool => ($s->data['layout'] ?? null) === 'centers');
        if ($old) {
            $school->sections()->create([
                'type' => 'media_cards', 'is_visible' => true, 'sort_order' => $old->sort_order,
                'data' => [
                    'layout' => 'centers', 'eyebrow' => 'Our Centers', 'heading' => 'Discover the centers driving innovation',
                    'body' => $intro?->data['body'] ?? 'SAMPLE – replace with a short introduction to the centers connected with this School.',
                    'card_link_label' => 'View',
                    'items' => [
                        [
                            'title' => $old->data['heading'], 'body' => trim(html_entity_decode(strip_tags((string) ($old->data['body'] ?? '')), ENT_QUOTES | ENT_HTML5)),
                            'image' => $old->data['image'] ?? null, 'logo' => $ntpc, 'link_url' => $joint,
                        ],
                        [
                            'title' => 'SAMPLE – Center name', 'body' => 'SAMPLE – replace with a short description of this center and what students do there.',
                            'image' => Media::query()->where('original_name', self::Photos[1])->value('id'), 'logo' => null, 'link_url' => '/schools',
                        ],
                    ],
                ],
            ]);
            $old->update(['is_visible' => false]);
        }

        // The jointly created centre shows its supporter's logo wherever it is a card.
        if ($intro && $ntpc) {
            $data = $intro->data;
            foreach ($data['items'] ?? [] as $i => $item) {
                if (($item['link_url'] ?? null) === $joint && empty($item['logo'])) {
                    $data['items'][$i]['logo'] = $ntpc;
                }
            }
            $intro->update(['data' => $data]);
        }
    }
};
