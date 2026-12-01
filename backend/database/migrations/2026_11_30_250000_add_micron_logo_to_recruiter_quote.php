<?php

use App\Models\Partner;
use App\Models\Program;
use App\Support\ContentCache;
use Illuminate\Database\Migrations\Migration;

/**
 * Recruiter quotes show the company's logo as designed, where the media library has it.
 */
return new class extends Migration
{
    public function up(): void
    {
        $logo = Partner::query()->where('slug', 'micron')->value('logo_id');
        // A fresh or test database has no such partner.
        if (! $logo) {
            return;
        }

        foreach (Program::query()->get() as $program) {
            $details = $program->details ?? [];
            $changed = false;
            foreach ($details['recruiter_quotes']['items'] ?? [] as $i => $item) {
                if (($item['name'] ?? null) === 'Micron Technology' && empty($item['logo'])) {
                    $details['recruiter_quotes']['items'][$i]['logo'] = $logo;
                    $changed = true;
                }
            }
            if ($changed) {
                $program->update(['details' => $details]);
            }
        }

        ContentCache::flush();
    }

    public function down(): void
    {
        // Remove the logo in the program editor.
    }
};
