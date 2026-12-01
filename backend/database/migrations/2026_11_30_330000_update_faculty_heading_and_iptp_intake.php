<?php

use App\Models\PageSection;
use App\Models\Program;
use App\Support\ContentCache;
use Illuminate\Database\Migrations\Migration;

/**
 * New wording for the "Featured Faculty" heading, and the August 2027 intake on the three iPTP programs.
 */
return new class extends Migration
{
    public function up(): void
    {
        PageSection::query()->where('type', 'people')->get()
            ->filter(fn (PageSection $section): bool => ($section->data['heading'] ?? null) === 'Featured Faculty')
            ->each(fn (PageSection $section) => $section->update([
                'data' => array_merge($section->data, ['heading' => 'The Minds Behind Tomorrow’s Makers']),
            ]));

        Program::query()
            ->whereIn('slug', ['iptp-automation', 'iptp-semiconductor-manufacturing', 'iptp-industrial-robotics'])
            ->get()->each->update(['intake' => 'August 2027']);

        ContentCache::flush();
    }

    public function down(): void
    {
        // Change the heading and intake in the editor.
    }
};
