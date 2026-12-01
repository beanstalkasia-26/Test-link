<?php

use App\Models\Media;
use App\Models\Program;
use App\Support\ContentCache;
use Illuminate\Database\Migrations\Migration;

/**
 * Program Overview as designed: it ends with the partner cards, so the Faculty block is switched off, and every
 * partner card has a photograph. Both can be changed in the program editor.
 */
return new class extends Migration
{
    // Stand-in photographs, used in turn until a partner has its own.
    private const Photos = ['p104', 'p105', 'p079', 'p011', 'p122', 'p035', 'p141', 'p114', 'p110', 'p101'];

    public function up(): void
    {
        $photos = collect(self::Photos)
            ->map(fn (string $code): ?int => Media::query()->where('original_name', "partnership-{$code}.webp")->value('id'))
            ->filter()->values();

        foreach (Program::query()->withCount('faculty')->get() as $program) {
            $changes = [];

            // Only where the block would show sample people; real faculty stay on the page.
            if ($program->faculty_count === 0) {
                // One older record holds its list as text rather than a list.
                $hidden = is_array($program->hidden_blocks) ? $program->hidden_blocks : [];
                $changes['hidden_blocks'] = array_values(array_unique([...$hidden, 'faculty']));
            }

            $details = $program->details ?? [];
            if ($photos->isNotEmpty()) {
                foreach ($details['partners']['items'] ?? [] as $i => $item) {
                    if (empty($item['image'])) {
                        $details['partners']['items'][$i]['image'] = $photos[$i % $photos->count()];
                    }
                }
                if ($details !== ($program->details ?? [])) {
                    $changes['details'] = $details;
                }
            }

            if ($changes) {
                $program->update($changes);
            }
        }

        ContentCache::flush();
    }

    public function down(): void
    {
        // Switch the Faculty block back on, or change the photographs, in the program editor.
    }
};
