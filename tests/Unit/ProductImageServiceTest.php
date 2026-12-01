<?php

namespace Tests\Unit;

use App\Services\ProductImageService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class ProductImageServiceTest extends TestCase
{
    public function test_small_images_keep_size_and_become_webp(): void
    {
        Storage::fake('local');
        $path = (new ProductImageService)->store(UploadedFile::fake()->image('a.png', 300, 200));

        $info = getimagesizefromstring(Storage::disk('local')->get($path));
        $this->assertSame([300, 200], [$info[0], $info[1]]);
        $this->assertSame('image/webp', $info['mime']);
    }

    public function test_corrupted_file_is_rejected(): void
    {
        Storage::fake('local');
        $this->expectException(RuntimeException::class);
        (new ProductImageService)->store(UploadedFile::fake()->createWithContent('x.jpg', 'not an image'));
    }

    public function test_delete_ignores_paths_outside_products_directory(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('secret.txt', 'x');
        (new ProductImageService)->delete('secret.txt');
        Storage::disk('local')->assertExists('secret.txt');
    }
}
