<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Armazena imagens de produtos no disco privado ("local" => storage/app/private).
 *
 * Toda imagem enviada é decodificada e re-codificada em WebP com GD: isso remove
 * metadados (EXIF/GPS), descarta qualquer conteúdo embutido no arquivo original e
 * limita a resolução, reduzindo o peso servido ao visitante.
 */
class ProductImageService
{
    public const DIRECTORY = 'products';

    public const MAX_DIMENSION = 1600;

    public const QUALITY = 82;

    public function store(UploadedFile $file): string
    {
        $data = file_get_contents($file->getRealPath());
        $source = $data === false ? false : @imagecreatefromstring($data);
        if ($source === false) {
            throw new RuntimeException('Arquivo de imagem inválido.');
        }

        $image = $this->resize($source);
        imagepalettetotruecolor($image);
        imagealphablending($image, true);
        imagesavealpha($image, true);

        ob_start();
        imagewebp($image, null, self::QUALITY);
        $webp = (string) ob_get_clean();
        imagedestroy($image);

        $path = self::DIRECTORY.'/'.Str::uuid()->toString().'.webp';
        Storage::disk('local')->put($path, $webp);

        return $path;
    }

    public function delete(?string $path): void
    {
        if ($path && str_starts_with($path, self::DIRECTORY.'/')) {
            Storage::disk('local')->delete($path);
        }
    }

    public function absolutePath(string $path): ?string
    {
        $disk = Storage::disk('local');

        return $disk->exists($path) ? $disk->path($path) : null;
    }

    private function resize(\GdImage $src): \GdImage
    {
        $w = imagesx($src);
        $h = imagesy($src);
        $scale = min(1, self::MAX_DIMENSION / max($w, $h));
        if ($scale >= 1) {
            return $src;
        }
        $nw = (int) round($w * $scale);
        $nh = (int) round($h * $scale);
        $dst = imagecreatetruecolor($nw, $nh);
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
        imagedestroy($src);

        return $dst;
    }
}
