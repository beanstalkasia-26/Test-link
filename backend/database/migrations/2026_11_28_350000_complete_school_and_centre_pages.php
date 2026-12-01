<?php

use App\Models\Centre;
use App\Models\PageSection;
use App\Models\School;
use App\Support\ContentCache;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Brings every school and centre page to the section list of the school design. Sections that have no supplied
 * content are added with text marked as sample.
 */
return new class extends Migration
{
    private const Sample = 'SAMPLE – replace with real content.';

    public function up(): void
    {
        $smt = School::query()->where('slug', 'school-of-manufacturing-technologies')->first();
        $computing = Centre::query()->where('slug', 'centre-of-advanced-computing-ai')->first();
        // A fresh or test database has no page content to complete.
        if (! $smt || ! $computing?->sections()->exists()) {
            return;
        }

        DB::transaction(function () use ($smt): void {
            $this->manufacturing($smt);
            foreach (Centre::query()->whereIn('slug', ['coe-in-automotive-engineering', 'centre-of-advanced-computing-ai'])->get() as $centre) {
                $this->complete($centre);
            }
            foreach (Centre::query()->whereIn('slug', ['center-of-management', 'experiential-learning-center-for-sustainable-energy-circularity'])->get() as $centre) {
                $this->fill($centre);
            }
        });

        ContentCache::flush();
    }

    public function down(): void
    {
        // Added sections can be hidden or removed in the editor.
    }

    private function manufacturing(School $school): void
    {
        foreach ($school->sections()->get() as $section) {
            $data = $section->data;
            $centres = $section->type === 'media_cards' && ($data['layout'] ?? '') === 'centers';
            if ($centres || $section->type === 'story_tabs') {
                $section->update(['is_visible' => true]);
            }
            if ($section->type === 'partners_showcase') {
                // Partners without a photograph of their own borrow one from the School's laboratories.
                $covers = ['fanuc' => 34, 'rockwell-automation' => 35, 'festo' => 68, 'amdec' => 65, 'lt-heavy-engineering' => 10, 'purdue-university-northwest' => 82];
                $section->update(['data' => array_merge($data, [
                    'stories_layout' => 'peek', 'story_link_label' => 'Read story', 'story_highlight' => 'SAMPLE – Hiring 100+ students annually',
                    'stories_cta_label' => 'Read all stories', 'stories_cta_url' => '/partnerships',
                    'story_images' => array_map(fn (string $slug, int $image): array => ['slug' => $slug, 'image' => $image], array_keys($covers), $covers),
                ])]);
            }
        }
    }

    /** A centre that has its own content gets only the sections still missing from the design. */
    private function complete(Centre $centre): void
    {
        $sections = $centre->sections()->get();
        foreach ($sections->where('type', 'video_feature') as $leader) {
            $data = $leader->data;
            $data['name'] = ($data['name'] ?? null) ?: 'SAMPLE – Director name';
            // Punctuation as in the centre's document.
            $data['body'] = str_replace('growth of the nation through', 'growth of the nation, through', $data['body'] ?? '');
            $leader->update(['data' => $data]);
        }

        $order = (int) $sections->max('sort_order');
        $shown = $sections->where('is_visible', true);
        $add = function (string $type, array $data) use ($centre, &$order): void {
            $centre->sections()->create(['type' => $type, 'data' => $data, 'is_visible' => true, 'sort_order' => ++$order]);
        };
        if (! $shown->contains(fn (PageSection $s): bool => $s->type === 'media_cards' && ($s->data['layout'] ?? '') === 'partners')) {
            $add('media_cards', $this->partners());
        }
        if (! $shown->contains('type', 'story_tabs')) {
            $add('story_tabs', $this->training($centre));
        }
        foreach ($this->closing() as $type => $data) {
            if (! $shown->contains('type', $type)) {
                $add($type, $data);
            }
        }
    }

    /** A centre with no sections yet gets the whole design. */
    private function fill(Centre $centre): void
    {
        if ($centre->sections()->exists()) {
            return;
        }
        $images = [$centre->image_id, 10, 11, 21];
        $cards = fn (string $title, string $tag = ''): array => array_map(fn (int $i): array => array_filter([
            'title' => 'SAMPLE – '.$title.' '.($i + 1), 'body' => self::Sample, 'image' => $images[$i], 'tag' => $tag,
        ]), [0, 1, 2, 3]);

        $plan = [
            ['page_hero', ['eyebrow' => 'Centers', 'title' => $centre->name, 'body' => self::Sample, 'image' => $centre->image_id, 'cta_label' => 'Explore Programs', 'cta_url' => '#programs']],
            ['intro', ['heading' => 'About the Center', 'body' => $centre->body ?: '<p>'.e($centre->summary ?: self::Sample).'</p>']],
            ['pillars', ['layout' => 'pill', 'eyebrow' => 'Core Pillars', 'heading' => 'Core Pillars', 'items' => array_map(fn (array $c): array => ['title' => $c['title'], 'text' => $c['body'], 'image' => $c['image']], $cards('Core pillar'))]],
            ['media_cards', ['layout' => 'program_slides', 'tone' => 'white', 'eyebrow' => 'Programs', 'heading' => 'Programs Built for Impact', 'items' => $cards('Program')]],
            ['video_feature', ['layout' => 'overlay', 'heading' => 'From the Director’s Desk', 'body' => self::Sample, 'name' => 'SAMPLE – Director name', 'role' => 'SAMPLE – Designation', 'image' => $centre->image_id]],
            ['media_cards', ['layout' => 'tall', 'eyebrow' => 'Faculty', 'heading' => 'Learn from the Best', 'items' => $cards('Faculty member')]],
            ['media_cards', ['layout' => 'labs', 'tone' => 'purple', 'eyebrow' => 'Labs & Infrastructure', 'heading' => 'World-Class Experiential & Living Labs', 'body' => self::Sample, 'cta_label' => 'Explore Labs', 'cta_url' => '/academics/labs-and-infrastructure', 'items' => $cards('Lab')]],
            ['media_cards', $this->partners()],
            ['story_tabs', $this->training($centre)],
        ];
        foreach ($this->closing() as $type => $data) {
            $plan[] = [$type, $data];
        }
        foreach ($plan as $i => [$type, $data]) {
            $centre->sections()->create(['type' => $type, 'data' => $data, 'is_visible' => true, 'sort_order' => $i]);
        }
    }

    private function partners(): array
    {
        return [
            'layout' => 'partners', 'heading' => 'Industry & Academic Partnerships', 'body' => self::Sample,
            'items' => array_map(fn (int $i): array => [
                'title' => 'SAMPLE – Partner '.$i, 'tag' => $i % 2 ? 'Industry Partner' : 'Academic Partner', 'body' => self::Sample, 'image' => null, 'logo' => null,
            ], [1, 2, 3, 4]),
        ];
    }

    private function training(Centre $centre): array
    {
        return [
            'heading' => 'Training & Development', 'body' => self::Sample, 'card_link_label' => 'Read story',
            'tabs' => array_map(fn (string $label): array => ['label' => $label, 'cards' => [[
                'image' => $centre->image_id, 'title' => 'SAMPLE – '.$label.' title', 'subtitle' => 'SAMPLE – replace with real title', 'text' => self::Sample,
            ]]], ['Research', 'Corporate training']),
        ];
    }

    private function closing(): array
    {
        return [
            'events_carousel' => ['layout' => 'wide', 'heading' => 'Upcoming Events', 'body' => 'Join us at our upcoming events as we collaborate, learn, and drive meaningful change.'],
            'achievements' => ['layout' => 'rows', 'tone' => 'gradient', 'heading' => 'Awards & Achievements', 'body' => self::Sample, 'items' => array_map(fn (int $year): array => [
                'icon' => 'trophy', 'value' => (string) $year, 'title' => 'SAMPLE – Award title', 'text' => self::Sample,
            ], [2026, 2025, 2024, 2023])],
            'news_carousel' => ['limit' => 8, 'cta_url' => '/media', 'heading' => 'News & Insights', 'cta_label' => 'View all insights', 'post_type' => 'news'],
        ];
    }
};
