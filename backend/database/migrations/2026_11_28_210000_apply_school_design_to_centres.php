<?php

use App\Models\Centre;
use App\Models\PageSection;
use App\Support\ContentCache;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Gives the Automotive Engineering and Advanced Computing centres the section layouts of the school design,
 * keeping their content. Replaced sections are hidden, not deleted, so they can be switched back on.
 */
return new class extends Migration
{
    public function up(): void
    {
        $centres = Centre::query()->whereIn('slug', ['coe-in-automotive-engineering', 'centre-of-advanced-computing-ai'])->get();

        DB::transaction(function () use ($centres): void {
            foreach ($centres as $centre) {
                $this->restyle($centre);
            }
        });

        ContentCache::flush();
    }

    public function down(): void
    {
        // The earlier sections are hidden and can be switched back on in the editor.
    }

    private function restyle(Centre $centre): void
    {
        $sections = $centre->sections()->orderBy('sort_order')->orderBy('id')->get();
        // A fresh database has no centre content; story tabs mean the centre was already restyled.
        if ($sections->where('type', 'pillars')->isEmpty()) {
            return;
        }

        foreach ($sections as $section) {
            $data = $section->data;
            $heading = $data['heading'] ?? '';

            if ($section->type === 'media_cards' && str_starts_with($heading, 'Programs')) {
                $section->update(['data' => array_merge($data, ['layout' => 'program_slides', 'tone' => 'white'])]);
            }
            if ($section->type === 'media_cards' && str_contains($heading, 'Lab')) {
                $section->update(['data' => array_merge($data, [
                    'layout' => 'labs', 'tone' => 'purple',
                    'items' => array_map(fn (array $i): array => array_merge($i, ['tag' => null]), $data['items'] ?? []),
                ])]);
            }
            if ($section->type === 'video_feature') {
                $section->update(['data' => array_merge($data, ['layout' => 'overlay'])]);
            }
            if ($section->type === 'people') {
                $section->update(['data' => array_merge($data, ['tone' => 'gradient', 'eyebrow' => null])]);
            }
            if ($section->type === 'value_list' && str_contains($heading, 'Partnerships') && $section->is_visible) {
                $this->replace($centre, $section, 'media_cards', [
                    'layout' => 'partners', 'heading' => $heading, 'body' => $data['body'] ?? null,
                    'items' => array_map($this->partnerCard(...), $data['items'] ?? []),
                ]);
            }
            if ($section->type === 'value_list' && str_contains($heading, 'Training') && $section->is_visible) {
                $photos = $sections->firstWhere('type', 'pillars')->data['items'] ?? [];
                $this->replace($centre, $section, 'story_tabs', [
                    'heading' => $heading, 'body' => $data['body'] ?? null,
                    'tabs' => [['label' => 'Research & training', 'cards' => array_map(fn (array $item, int $i): array => [
                        'image' => $photos[$i % max(1, count($photos))]['image'] ?? $centre->image_id,
                        'title' => $item['title'], 'text' => $item['text'] ?? null,
                    ], $data['items'] ?? [], array_keys($data['items'] ?? []))]],
                ]);
            }
        }
    }

    /** The new section takes the old one's place; the old one is kept, hidden. */
    private function replace(Centre $centre, PageSection $old, string $type, array $data): void
    {
        $centre->sections()->create(['type' => $type, 'data' => $data, 'is_visible' => true, 'sort_order' => $old->sort_order]);
        $old->update(['is_visible' => false]);
    }

    private function partnerCard(array $row): array
    {
        [$kind, $name] = str_contains($row['title'], ': ') ? explode(': ', $row['title'], 2) : [null, $row['title']];

        return [
            'title' => $name, 'body' => $row['text'] ?? null, 'image' => null, 'logo' => null,
            'tag' => $kind === 'Academic' ? 'Academic Partner' : 'Industry Partner',
        ];
    }
};
