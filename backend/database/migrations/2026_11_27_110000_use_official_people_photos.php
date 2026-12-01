<?php

use App\Models\Faculty;
use App\Models\Leader;
use App\Models\Media;
use App\Services\MediaUploader;
use App\Support\ContentCache;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Sets director, council, management and faculty photos to the ones published on www.namtech.ac.
 * People are matched by name; nobody is created and no other field changes.
 */
return new class extends Migration
{
    public function up(): void
    {
        $folder = database_path('seeders/assets/people');
        $people = json_decode((string) file_get_contents($folder.'/people.json'), true, flags: JSON_THROW_ON_ERROR);
        $uploader = app(MediaUploader::class);
        $stored = [];

        $leaders = Leader::query()->get();
        $faculty = Faculty::query()->get();

        foreach ($people as $person) {
            $records = $person['group'] === 'faculty' ? $faculty : $leaders->where('group', $person['group']);
            $record = $records->first(fn ($item) => $this->key($item->name) === $this->key($person['name']));
            if (! $record) {
                continue;
            }

            $path = $folder.'/'.$person['file'];
            $hash = md5_file($path);
            $media = $stored[$hash] ?? $this->existing($path, $hash)
                ?? $uploader->storePath($path, $person['file'], ['alt' => $record->name, 'credit' => 'NAMTECH'], true);
            $stored[$hash] = $media;

            if ($record->photo_id !== $media->id) {
                $record->update(['photo_id' => $media->id]);
            }
        }

        ContentCache::flush();
    }

    public function down(): void
    {
        // Photos can be changed again in the CMS.
    }

    /** Names compared without titles, spacing or punctuation. */
    private function key(string $name): string
    {
        $words = preg_split('/[^a-z]+/', Str::lower(Str::ascii($name)), -1, PREG_SPLIT_NO_EMPTY);

        return implode('', array_diff($words, ['dr', 'mr', 'ms', 'mrs', 'prof', 'ing']));
    }

    /** Reuses an identical image that is already in the media library. */
    private function existing(string $path, string $hash): ?Media
    {
        return Media::query()->where('size', filesize($path))->get()->first(
            fn (Media $media) => Storage::disk('local')->exists($media->filename)
                && md5((string) Storage::disk('local')->get($media->filename)) === $hash
        );
    }
};
