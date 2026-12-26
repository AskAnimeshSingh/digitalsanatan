<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class MediaService
{
    public const WIDTHS = [480, 960];

    private const MAX_WIDTH = 1600;

    /** Stores an image as WebP (max 1600px) plus smaller responsive variants. */
    public function image(UploadedFile $file, string $folder): string
    {
        $info = @getimagesize($file->getRealPath());
        if (! $info || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP, IMAGETYPE_GIF], true)) {
            throw ValidationException::withMessages(['image' => 'Only JPG, PNG, WebP or GIF images are allowed.']);
        }
        if ($info[0] * $info[1] > 40_000_000) {
            throw ValidationException::withMessages(['image' => 'Image dimensions are too large (max 40 megapixels).']);
        }

        $source = imagecreatefromstring(file_get_contents($file->getRealPath()));
        if ($info[2] === IMAGETYPE_JPEG) {
            $source = $this->orient($source, $file->getRealPath());
        }
        imagepalettetotruecolor($source);

        $name = $folder.'/'.now()->format('Y/m').'/'.Str::lower((string) Str::ulid());
        $disk = Storage::disk('public');
        $disk->put($name.'.webp', $this->encode($source, self::MAX_WIDTH));
        foreach (self::WIDTHS as $width) {
            if (imagesx($source) > $width) {
                $disk->put($name.'-'.$width.'.webp', $this->encode($source, $width));
            }
        }

        return $name.'.webp';
    }

    /** Audio/video/PDF: MIME is verified by the validator before this is called. */
    public function file(UploadedFile $file, string $folder): string
    {
        return $file->store($folder.'/'.now()->format('Y/m'), 'public');
    }

    public function delete(?string $path): void
    {
        if (blank($path) || str_starts_with($path, 'images/') || str_starts_with($path, 'http')) {
            return;
        }
        $files = [$path];
        if (str_ends_with($path, '.webp')) {
            foreach (self::WIDTHS as $width) {
                $files[] = substr($path, 0, -5).'-'.$width.'.webp';
            }
        }
        Storage::disk('public')->delete($files);
    }

    private function encode(\GdImage $source, int $maxWidth): string
    {
        $image = imagesx($source) > $maxWidth ? imagescale($source, $maxWidth, -1, IMG_BICUBIC) : $source;
        imagealphablending($image, false);
        imagesavealpha($image, true);
        ob_start();
        imagewebp($image, null, 80);

        return ob_get_clean();
    }

    private function orient(\GdImage $image, string $path): \GdImage
    {
        $orientation = function_exists('exif_read_data') ? (@exif_read_data($path)['Orientation'] ?? 1) : 1;
        $angle = [3 => 180, 6 => -90, 8 => 90][$orientation] ?? 0;

        return $angle ? imagerotate($image, $angle, 0) : $image;
    }
}
