<?php

use App\Models\Program;
use App\Support\ContentCache;
use Illuminate\Database\Migrations\Migration;

/**
 * The website change list asks for the "Student Testimonials" block to be removed from the master program
 * pages. The quotes are kept; the block can be switched back on in the program editor.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (Program::query()->where('level', 'postgraduate')->get() as $program) {
            $program->update(['hidden_blocks' => array_values(array_unique([...($program->hidden_blocks ?? []), 'testimonials']))]);
        }

        ContentCache::flush();
    }

    public function down(): void
    {
        // Switch the block back on in the program editor.
    }
};
