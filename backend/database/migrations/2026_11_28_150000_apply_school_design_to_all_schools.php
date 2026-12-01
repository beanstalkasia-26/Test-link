<?php

use App\Models\Partner;
use App\Models\PageSection;
use App\Models\Program;
use App\Models\School;
use App\Support\ContentCache;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Gives the Design & AI, Robotics and Sustainability schools the section layouts of the school design, keeping
 * their content, and removes the second programs and partners lists from the Manufacturing Technologies school.
 * Replaced sections are hidden, not deleted, so they can be switched back on in the editor.
 */
return new class extends Migration
{
    private const EventsIntro = 'Join us at our upcoming events as we collaborate, learn, and drive meaningful change.';

    private const AwardsIntro = 'Awarded for ideas that don’t just stay on paper, but create measurable, sustainable impact.';

    public function up(): void
    {
        $schools = School::query()->whereIn('slug', [
            'school-of-manufacturing-technologies', 'school-of-manufacturing-design-ai', 'school-of-robotics', 'school-of-sustainability',
        ])->get()->keyBy('slug');
        // A fresh or test database has no school content to restyle.
        if ($schools->count() < 4 || ! Program::query()->where('slug', 'master-in-robotics-engineering-and-management')->exists()) {
            return;
        }

        DB::transaction(function () use ($schools): void {
            $this->manufacturing($schools['school-of-manufacturing-technologies']);
            foreach (['school-of-manufacturing-design-ai', 'school-of-robotics', 'school-of-sustainability'] as $slug) {
                $this->restyle($schools[$slug]);
            }
        });

        ContentCache::flush();
    }

    public function down(): void
    {
        // The earlier sections are hidden and can be switched back on in the editor.
    }

    private function manufacturing(School $school): void
    {
        $sections = $school->sections()->get();
        $showcase = $sections->firstWhere('type', 'partners_showcase');
        $list = $sections->first(fn (PageSection $s): bool => $s->type === 'card_grid' && ($s->data['heading'] ?? '') === 'Academic Partnerships and Industry Alliances');

        foreach ($sections as $section) {
            if ($section->type === 'media_cards' && ($section->data['heading'] ?? '') === 'Programs Built for Impact') {
                $section->update(['is_visible' => false]);
            }
        }
        // The school design lists awards as ruled rows.
        $awards = $sections->firstWhere('type', 'achievements');
        $awards?->update(['data' => array_merge($awards->data, ['layout' => 'rows'])]);

        // The design shows partners once: the partner stories take over the names from the second list.
        if ($showcase && $list) {
            $slugs = ['siemens', 'abb', 'fanuc', 'rockwell-automation', 'festo', 'schneider-electric', 'amdec', 'lt-heavy-engineering',
                'purdue-university-northwest', 'carnegie-mellon-university', 'mit'];
            $showcase->update(['data' => array_merge($showcase->data, [
                'category' => null, 'only' => array_map(fn (string $s): array => ['partner' => $s], $slugs),
            ])]);
            $list->update(['is_visible' => false]);
        }
    }

    private function restyle(School $school): void
    {
        $sections = $school->sections()->orderBy('sort_order')->get();
        if ($sections->contains('type', 'programs_tabs')) {
            return;
        }
        $order = [];

        foreach ($sections as $section) {
            $data = $section->data;
            $heading = $data['heading'] ?? '';

            if ($section->type === 'media_cards' && str_starts_with($heading, 'Programs')) {
                $summaries = collect($data['items'] ?? [])
                    ->filter(fn (array $i): bool => empty($i['_hidden']) && ! empty($i['body']) && ! empty($i['link_url']))
                    ->map(fn (array $i): array => ['program' => basename($i['link_url']), 'text' => Str::limit($i['body'], 497, '…')])
                    ->values()->all();
                $section->update(['is_visible' => false]);
                $order[] = $section;
                $order[] = $this->make($school, 'programs_tabs', [
                    'tone' => 'white', 'school' => $school->slug, 'eyebrow' => 'All Programs',
                    'heading' => 'Explore all programs at '.$school->name, 'summaries' => $summaries,
                ]);

                continue;
            }
            if ($section->type === 'video_feature') {
                $section->update(['data' => array_merge($data, ['layout' => 'overlay'])]);
            }
            if ($section->type === 'people') {
                $section->update(['data' => array_merge($data, ['tone' => 'gradient', 'eyebrow' => null])]);
            }
            if ($section->type === 'media_cards' && str_contains($heading, 'Living Labs')) {
                $section->update(['data' => array_merge($data, [
                    'layout' => 'labs', 'tone' => 'purple',
                    'items' => array_map(fn (array $i): array => array_merge($i, ['tag' => null]), $data['items'] ?? []),
                ])]);
            }
            if ($section->type === 'value_list' && str_contains($heading, 'Partnerships')) {
                $section->update(['is_visible' => false]);
                $order[] = $section;
                $order[] = $this->make($school, 'media_cards', [
                    'layout' => 'partners', 'heading' => $heading, 'body' => $data['body'] ?? null,
                    'items' => array_map($this->partnerCard(...), $data['items'] ?? []),
                ]);

                continue;
            }
            // Robotics keeps its innovation story, now as the middle tab of Training & Development.
            if ($section->type === 'image_text' && $heading === 'Innovation') {
                $section->update(['is_visible' => false]);
                $order[] = $section;

                continue;
            }
            if ($section->type === 'events_carousel') {
                $section->update(['data' => array_merge($data, ['layout' => 'wide', 'body' => ($data['body'] ?? null) ?: self::EventsIntro])]);
            }
            if ($section->type === 'achievements') {
                $section->update(['data' => array_merge($data, [
                    'layout' => 'rows', 'tone' => 'gradient', 'body' => ($data['body'] ?? null) ?: self::AwardsIntro,
                    'items' => $data['items'] ?: $this->sampleAwards(),
                ])]);
            }
            $order[] = $section;
        }

        // Every school page has a faculty row after the message from its leader.
        if (! $sections->contains('type', 'people')) {
            $at = collect($order)->search(fn (PageSection $s): bool => $s->type === 'video_feature');
            $faculty = $this->make($school, 'people', [
                'layout' => 'carousel', 'tone' => 'gradient', 'school' => $school->slug, 'limit' => 24,
                'heading' => 'The Experts Driving Your Learning', 'body' => 'SAMPLE – replace with real content.',
            ]);
            array_splice($order, $at === false ? count($order) : $at + 1, 0, [$faculty]);
        }

        // The sections the design has after the partners, added where the school does not have them yet.
        $tail = [];
        foreach (['story_tabs', 'events_carousel', 'achievements', 'news_carousel'] as $type) {
            $existing = collect($order)->firstWhere('type', $type);
            $tail[] = $existing ?? $this->make($school, $type, match ($type) {
                'story_tabs' => $this->training($school, $sections->first(fn (PageSection $s): bool => $s->type === 'image_text' && ($s->data['heading'] ?? '') === 'Innovation')),
                'events_carousel' => ['layout' => 'wide', 'heading' => 'Upcoming Events', 'body' => self::EventsIntro, 'school' => $school->slug, 'cta_url' => '/events', 'cta_label' => 'View all events'],
                'achievements' => ['layout' => 'rows', 'tone' => 'gradient', 'heading' => 'Awards & Achievements', 'body' => self::AwardsIntro, 'items' => $this->sampleAwards()],
                'news_carousel' => ['limit' => 8, 'cta_url' => '/media', 'heading' => 'News & Insights', 'cta_label' => 'View all insights', 'post_type' => 'news'],
            });
        }
        $order = collect($order)->reject(fn (PageSection $s): bool => in_array($s->type, ['story_tabs', 'events_carousel', 'achievements', 'news_carousel'], true))
            ->concat($tail)->values();

        foreach ($order as $i => $section) {
            $section->update(['sort_order' => $i]);
        }
    }

    private function make(School $school, string $type, array $data): PageSection
    {
        return $school->sections()->create(['type' => $type, 'data' => $data, 'is_visible' => true, 'sort_order' => 99]);
    }

    private function partnerCard(array $row): array
    {
        [$kind, $name] = str_contains($row['title'], ': ') ? explode(': ', $row['title'], 2) : [null, $row['title']];
        $slugs = [
            'National Thermal Power' => 'ntpc', 'KPMG' => 'kpmg-in-india', 'Roorkee' => 'iit-roorkee', 'TUM Asia' => 'tum-asia',
            'AMDEC' => 'amdec', 'L&T' => 'lt-heavy-engineering', 'Siemens' => 'siemens',
        ];
        $slug = collect($slugs)->first(fn (string $s, string $needle): bool => str_contains($name, $needle));

        return [
            'title' => $name, 'body' => $row['text'] ?? null, 'image' => null,
            'logo' => $slug ? Partner::query()->where('slug', $slug)->value('logo_id') : null,
            'tag' => str_starts_with($name, 'Academic') || $kind === 'Academic' ? 'Academic Partner' : 'Industry Partner',
        ];
    }

    private function training(School $school, ?PageSection $innovation): array
    {
        $photo = $school->sections()->where('type', 'pillars')->first()?->data['items'][0]['image'] ?? $school->image_id;
        $sample = fn (string $kind): array => [[
            'image' => $photo, 'title' => 'SAMPLE – '.$kind.' title', 'subtitle' => 'SAMPLE – replace with real title',
            'text' => 'SAMPLE – replace with a short summary of this project or program.',
        ]];
        $tabs = [['label' => 'Research', 'cards' => $sample('Research project')]];
        if ($innovation) {
            $tabs[] = ['label' => 'Innovation', 'cards' => [[
                'image' => $innovation->data['image'] ?? $photo, 'title' => 'Mobile Manipulator',
                'text' => Str::limit(trim(html_entity_decode(strip_tags(str_replace('</p>', ' ', $innovation->data['body'] ?? '')))), 697, '…'),
            ]]];
        }
        $tabs[] = ['label' => 'Corporate training', 'cards' => $sample('Training program')];

        return ['heading' => 'Training & Development', 'body' => 'SAMPLE – replace with real content.', 'card_link_label' => 'Read story', 'tabs' => $tabs];
    }

    private function sampleAwards(): array
    {
        return array_map(fn (int $i): array => [
            'icon' => 'award', 'value' => '2026', 'title' => 'SAMPLE – Award title '.$i, 'text' => 'SAMPLE – replace with real content.',
        ], [1, 2, 3, 4]);
    }
};
