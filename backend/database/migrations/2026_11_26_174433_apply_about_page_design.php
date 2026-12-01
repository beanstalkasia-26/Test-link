<?php

use App\Models\Page;
use App\Support\ContentCache;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Brings the About Us page in line with the Figma layout. Existing copy is kept; gaps get "SAMPLE –" content. */
return new class extends Migration
{
    private const Pending = 'Content to be confirmed.';

    private const Sample = 'SAMPLE – Short supporting copy that will be replaced with approved content. It shows the length and position of this text in the layout.';

    public function up(): void
    {
        $page = Page::query()->where('path', 'about')->first();
        if (! $page) {
            return;
        }

        DB::transaction(function () use ($page): void {
            foreach ($page->sections()->get() as $section) {
                $data = $section->data ?? [];

                switch ($section->type) {
                    case 'image_statement':
                        if (empty($data['eyebrow']) && str_starts_with((string) ($data['heading'] ?? ''), 'Our ')) {
                            $data['eyebrow'] = $data['heading'];
                            $data['heading'] = 'SAMPLE – A headline for '.strtolower($data['eyebrow']);
                        }
                        $data['position'] = 'right';
                        break;

                    case 'value_list':
                        if (($data['body'] ?? self::Pending) === self::Pending) {
                            $data['body'] = self::Sample;
                        }
                        if (($data['items'][0]['title'] ?? self::Pending) === self::Pending) {
                            $data['items'] = array_map(fn (string $n): array => ['icon' => 'people', 'title' => "SAMPLE – Value {$n}", 'text' => self::Sample], ['one', 'two', 'three']);
                        }
                        break;

                    case 'card_grid':
                        foreach ($data['cards'] ?? [] as $i => $card) {
                            if (empty($card['body'])) {
                                $data['cards'][$i]['body'] = 'SAMPLE – One or two lines describing this area of work.';
                            }
                        }
                        break;

                    case 'timeline':
                        $data['body'] = ($data['body'] ?? null) ?: self::Sample;
                        foreach ($data['items'] ?? [] as $i => $item) {
                            if (($item['text'] ?? self::Pending) === self::Pending) {
                                $data['items'][$i]['text'] = self::Sample;
                            }
                        }
                        break;

                    case 'intro':
                        if (str_contains((string) ($data['body'] ?? ''), self::Pending)) {
                            $data['eyebrow'] = null;
                            $data['body'] = str_repeat('<p>'.self::Sample.'</p>', 3);
                        }
                        break;

                    case 'cta_band':
                        // Not part of the design; switch it back on in the CMS if wanted.
                        $section->is_visible = false;
                        break;
                }

                $section->data = $data;
                $section->save();
            }

            $founder = $page->sections()->where('type', 'intro')->first();
            if ($founder && ! $page->sections()->where('type', 'tabs')->exists()) {
                $page->sections()->where('sort_order', '>=', $founder->sort_order)->increment('sort_order');
                $page->sections()->create([
                    'type' => 'tabs',
                    'is_visible' => true,
                    'sort_order' => $founder->sort_order,
                    'data' => [
                        'heading' => 'About the Founder',
                        'tabs' => [
                            ['label' => 'AM/NS India', 'body' => str_repeat('<p>'.self::Sample.'</p>', 3)],
                            ['label' => 'SAMPLE – Second tab', 'body' => '<p>'.self::Sample.'</p>'],
                        ],
                    ],
                ]);
            }
        });

        ContentCache::flush();
    }

    public function down(): void
    {
        // Content edits are not reversed; earlier text can be restored in the CMS.
    }
};
