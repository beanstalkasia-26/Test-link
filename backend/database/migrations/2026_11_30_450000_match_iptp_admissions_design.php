<?php

use App\Models\MenuItem;
use App\Models\Program;
use App\Support\ContentCache;
use Illuminate\Database\Migrations\Migration;

/**
 * iPTP admissions follow their design: an introduction under each heading and a note on every document card.
 * The "iPTP Admissions" menu link opens that admissions tab.
 */
return new class extends Migration
{
    private const Listing = '/school-of-technical-education/iptp';

    public function up(): void
    {
        foreach (Program::query()->where('slug', 'like', 'iptp%')->get() as $program) {
            $details = $program->details ?? [];
            if (empty($details['documents']['items'])) {
                continue;
            }
            $details['admission_steps']['intro'] = ($details['admission_steps']['intro'] ?? null)
                ?: 'SAMPLE – replace with a short introduction to the admission process for this program.';
            $details['documents']['heading'] = 'Required documents';
            $details['documents']['intro'] = ($details['documents']['intro'] ?? null)
                ?: 'Submit the essentials to move one step closer to your future here.';
            foreach ($details['documents']['items'] as $i => $item) {
                $details['documents']['items'][$i]['text'] = ($item['text'] ?? null) ?: 'SAMPLE – replace with a short note about this document.';
            }
            $program->update(['details' => $details]);
        }

        if (Program::query()->where('slug', 'iptp-automation')->exists()) {
            MenuItem::query()->where('label', 'iPTP Admissions')->where('url', self::Listing)->get()
                ->each->update(['url' => self::Listing.'/automation#admissions']);
        }

        ContentCache::flush();
    }

    public function down(): void
    {
        // Change the program text or the menu link in their editors.
    }
};
