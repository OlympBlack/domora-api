<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

class ImageOptimizer
{
    private const MAX_DIMENSION = 1600;

    public function store(UploadedFile $file, string $directory): array
    {
        $source = $this->createSource($file);
        $width = imagesx($source);
        $height = imagesy($source);
        $ratio = min(1, self::MAX_DIMENSION / max($width, $height));
        $newWidth = max(1, (int) round($width * $ratio));
        $newHeight = max(1, (int) round($height * $ratio));
        $resampled = imagecreatetruecolor($newWidth, $newHeight);

        imagealphablending($resampled, false);
        imagesavealpha($resampled, true);
        imagecopyresampled($resampled, $source, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

        ob_start();
        imagewebp($resampled, null, 82);
        $contents = (string) ob_get_clean();
        imagedestroy($source);
        imagedestroy($resampled);

        $filename = Str::random(20).'.webp';
        $path = $directory.'/'.$filename;
        Storage::disk('public')->put($path, $contents);

        return ['path' => $path, 'mime' => 'image/webp', 'size' => strlen($contents)];
    }

    public function storeDocument(UploadedFile $file, string $directory): string
    {
        $extension = strtolower($file->getClientOriginalExtension());
        $filename = Str::random(20).'.'.$extension;
        $path = $directory.'/'.$filename;
        Storage::disk('public')->put($path, file_get_contents($file->getRealPath()));

        return $path;
    }

    public function delete(?string $path): void
    {
        if ($path !== null && $path !== '') {
            Storage::disk('public')->delete($path);
        }
    }

    private function createSource(UploadedFile $file): \GdImage
    {
        $path = $file->getRealPath();

        if ($path === false) {
            throw new RuntimeException('Fichier image illisible.');
        }

        $source = match (strtolower($file->getClientOriginalExtension())) {
            'jpg', 'jpeg' => imagecreatefromjpeg($path),
            'png' => imagecreatefrompng($path),
            'webp' => imagecreatefromwebp($path),
            default => false,
        };

        if ($source === false) {
            throw new RuntimeException('Format d\'image non pris en charge.');
        }

        return $source;
    }
}
