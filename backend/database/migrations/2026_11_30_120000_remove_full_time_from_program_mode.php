<?php

use App\Models\PageSection;
use App\Models\Program;
use App\Support\ContentCache;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Program modes no longer say "Full-time": "Full-time, On-campus" reads "On-campus", including where the mode is
 * listed in a banner or fact list. Sentences in descriptions and FAQ answers are left as written.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function (): void {
            foreach (Program::query()->get() as $program) {
                $mode = $this->mode((string) $program->mode);
                if ($mode !== (string) $program->mode) {
                    $program->update(['mode' => $mode]);
                }
            }
            foreach (PageSection::query()->get() as $section) {
                $data = $section->data ?? [];
                $changed = false;
                // Only short values that are a mode on their own, never running text.
                array_walk_recursive($data, function (&$value) use (&$changed): void {
                    if (is_string($value) && preg_match('/^(Mode:\s*)?Full[- ]time,\s*[A-Za-z -]{3,30}$/iu', $value)) {
                        $value = $this->mode($value);
                        $changed = true;
                    }
                });
                if ($changed) {
                    $section->update(['data' => $data]);
                }
            }
        });

        ContentCache::flush();
    }

    public function down(): void
    {
        // The earlier wording can be typed back in the editor.
    }

    private function mode(string $value): string
    {
        return preg_replace_callback('/\bFull[- ]time,\s*(\p{L})/iu', fn (array $m): string => mb_strtoupper($m[1]), $value);
    }
};
