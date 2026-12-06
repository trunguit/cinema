<?php

namespace Tests\Feature;

use App\Services\FilemanagerService;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FilemanagerImageUrlTest extends TestCase
{
    public function test_public_site_gets_the_webp_copy_then_the_original_never_the_thumbnail(): void
    {
        $disk = Storage::fake('public');
        $disk->put('media/files/phim/poster.jpg', 'original');
        $disk->put('media/files_thumb/phim/poster.jpg', 'thumbnail');
        $disk->put('media/files/phim/no-webp.png', 'original');
        $disk->put('media/files_thumb/phim/no-webp.png', 'thumbnail');
        $disk->put('media/files_webp/phim/poster.jpg.webp', 'webp');

        $files = app(FilemanagerService::class);

        $this->assertSame($disk->url('media/files_webp/phim/poster.jpg.webp'), $files->imageUrl('phim/poster.jpg'));
        $this->assertSame($disk->url('media/files/phim/no-webp.png'), $files->imageUrl('phim/no-webp.png'));
        $this->assertSame($disk->url('media/files_thumb/phim/poster.jpg'), $files->imagePreviewUrl('phim/poster.jpg'));

        $this->assertNull($files->imageUrl('phim/missing.jpg'));
        $this->assertNull($files->imageUrl('../.env'));
    }
}
