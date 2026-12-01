<?php

use App\Models\Leader;
use App\Support\ContentCache;
use Illuminate\Database\Migrations\Migration;

/**
 * Board of Directors biographies as published on namtech.ac/board-members. A profile that already has its own
 * biography is left alone.
 */
return new class extends Migration
{
    public function up(): void
    {
        $file = database_path('seeders/assets/people-2026-11/board-biographies.json');
        $biographies = json_decode((string) file_get_contents($file), true, flags: JSON_THROW_ON_ERROR);

        foreach ($biographies as $slug => $paragraphs) {
            $leader = Leader::query()->where('slug', $slug)->where('group', 'board')->first();
            // A fresh or test database has no such profile.
            if (! $leader || ! in_array(trim(strip_tags((string) $leader->bio)), ['', 'Content to be confirmed.'], true)) {
                continue;
            }
            $leader->update(['bio' => implode("\n", array_map(fn (string $text): string => '<p>'.e($text).'</p>', $paragraphs))]);
        }

        ContentCache::flush();
    }

    public function down(): void
    {
        // The earlier text can be restored from a database backup.
    }
};
