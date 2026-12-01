<?php

use App\Models\Page;
use App\Models\PageSection;
use App\Support\ContentCache;
use Illuminate\Database\Migrations\Migration;

/**
 * Admissions (postgraduate) follows its design: section order, headings, labels and the number of cards. Existing
 * words and figures are kept; places the design fills that have no real content yet are marked SAMPLE.
 */
return new class extends Migration
{
    private const Label = 'Postgraduate Programs';

    private const Intro = 'SAMPLE – replace with a short introduction to this section, in two or three sentences that tell applicants what they need to know.';

    public function up(): void
    {
        $page = Page::query()->where('path', 'admissions')->first();
        $sections = $page?->sections()->get()->sortBy('sort_order')->values();
        // A fresh or test database has no such page.
        if (! $page || $sections->isEmpty()) {
            return;
        }

        $first = fn (string $type) => $sections->first(fn (PageSection $s): bool => $s->type === $type && $s->is_visible);
        $merge = fn (?PageSection $s, array $data) => $s?->update(['data' => array_merge($s->data, $data)]);
        $head = fn (PageSection $s): array => ['eyebrow' => ($s->data['eyebrow'] ?? null) ?: self::Label, 'body' => ($s->data['body'] ?? null) ?: self::Intro];
        // Adds marked examples until a list is as long as in the design.
        $fill = function (array $list, int $count, Closure $sample): array {
            for ($i = count($list); $i < $count; $i++) {
                $list[] = $sample($i + 1);
            }

            return $list;
        };

        $merge($first('program_finder'), ['heading' => 'Explore Admissions by PG Program']);

        if ($s = $first('date_tables')) {
            $columns = $s->data['columns'] ?? [];
            foreach ($columns as $i => $column) {
                $columns[$i]['highlight'] = $i === 1;
            }
            $merge($s, $head($s) + ['columns' => $columns]);
        }
        if ($s = $first('eligibility')) {
            $merge($s, $head($s));
        }
        if ($s = $first('steps')) {
            $merge($s, array_merge($head($s), ['heading' => 'Admission Process']));
        }
        if ($s = $first('checklist_cards')) {
            $merge($s, array_merge($head($s), ['heading' => "Required\nDocuments", 'tone' => 'lavender', 'cards' => $fill($s->data['cards'] ?? [], 4, fn (int $n): array => [
                'icon' => 'document', 'title' => 'SAMPLE – Additional Documents',
                'items' => [['text' => 'SAMPLE – replace with a document'], ['text' => 'SAMPLE – replace with a document']],
            ])]));
        }
        if ($s = $first('fees')) {
            $rows = $s->data['rows'] ?? [];
            $amount = $s->data['fee_amount'] ?? null;
            $label = $s->data['fee_label'] ?? null;
            // The large figure repeats the tuition course fee from the list.
            if (! $amount && str_starts_with($rows[0]['label'] ?? '', 'Tuition')) {
                $amount = $rows[0]['value'];
                $label = $rows[0]['label'];
            }
            $merge($s, array_merge($head($s), [
                'heading' => "Fees and\nScholarships", 'fee_label' => $label, 'fee_amount' => $amount,
                'scholarships' => $fill($s->data['scholarships'] ?? [], 6, fn (int $n): array => [
                    'title' => "SAMPLE – Scholarship {$n}", 'text' => 'SAMPLE – replace with who it is for and what it covers.',
                ]),
                'notes' => $fill($s->data['notes'] ?? [], 3, fn (int $n): array => [
                    'icon' => 'people', 'title' => 'SAMPLE – Inclusions', 'text' => 'SAMPLE – replace with what the fee includes.',
                ]),
            ]));
        }
        if ($s = $first('contact_cards')) {
            $merge($s, ['items' => $fill($s->data['items'] ?? [], 4, fn (int $n): array => [
                'region' => 'SAMPLE – States or cities covered', 'name' => "SAMPLE – Representative {$n}",
                'phone' => null, 'email' => 'sample@example.com',
            ])]);
        }
        // The design has no student quotes here.
        $first('testimonials')?->update(['is_visible' => false]);

        $order = ['page_hero', 'program_finder', 'date_tables', 'eligibility', 'steps', 'checklist_cards', 'fees', 'feature_list', 'testimonials', 'contact_cards', 'faq', 'enquiry_form'];
        $page->sections()->get()->sortBy(fn (PageSection $s): array => [array_search($s->type, $order) === false ? 99 : array_search($s->type, $order), $s->sort_order])
            ->values()->each(fn (PageSection $s, int $i) => $s->update(['sort_order' => $i]));

        ContentCache::flush();
    }

    public function down(): void
    {
        // Change the sections back in the page editor.
    }
};
