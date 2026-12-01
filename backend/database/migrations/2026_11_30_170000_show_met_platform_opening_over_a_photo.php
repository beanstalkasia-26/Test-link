<?php

use App\Models\Media;
use App\Models\Page;
use App\Support\ContentCache;
use Illuminate\Database\Migrations\Migration;

/**
 * "Built to Build India" on the MET Platform page is set over a full-width photograph, like the statements on
 * About Us. The wording is unchanged; the photograph can be replaced in the editor.
 */
return new class extends Migration
{
    public function up(): void
    {
        $section = Page::query()->where('path', 'met-platform')->first()?->sections()->where('type', 'intro')->get()
            ->first(fn ($s): bool => ($s->data['heading'] ?? '') === 'Built to Build India');
        $photo = Media::query()->where('original_name', 'industry-placements-team.jpg')->value('id');
        if (! $section || ! $photo) {
            return;
        }

        $text = preg_replace('/<\/p>\s*/i', "\n", (string) ($section->data['body'] ?? ''));
        $text = trim(html_entity_decode(strip_tags((string) $text), ENT_QUOTES | ENT_HTML5, 'UTF-8'));

        $section->update(['type' => 'image_statement', 'data' => [
            'eyebrow' => 'MET Platform', 'heading' => 'Built to Build India', 'body' => $text, 'image' => $photo, 'position' => 'right',
        ]]);

        ContentCache::flush();
    }

    public function down(): void
    {
        // The earlier text section can be restored from a database backup.
    }
};
