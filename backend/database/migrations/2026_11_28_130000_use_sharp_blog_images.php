<?php

use App\Models\Media;
use App\Models\Post;
use App\Services\MediaUploader;
use App\Support\ContentCache;
use Illuminate\Database\Migrations\Migration;

/**
 * Blogs that showed a cropped, stretched banner get the larger image namtech.ac holds for the same post.
 */
return new class extends Migration
{
    public function up(): void
    {
        $folder = database_path('seeders/assets/blog-images');
        $images = json_decode((string) file_get_contents($folder.'/images.json'), true, flags: JSON_THROW_ON_ERROR);

        foreach ($images as $slug => $file) {
            $post = Post::query()->where('slug', $slug)->first();
            // A fresh or test database has no posts to update.
            if (! $post) {
                continue;
            }
            $name = 'sharp-'.$slug.'.jpg';
            $media = Media::query()->where('original_name', $name)->first()
                ?? app(MediaUploader::class)->storePath($folder.'/'.$file, $name, ['alt' => $post->title], sync: true);
            $post->update(['image_id' => $media->id]);
        }

        ContentCache::flush();
    }

    public function down(): void
    {
        // The earlier images stay in the media library; a database backup restores the old choice.
    }
};
