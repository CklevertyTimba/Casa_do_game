<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

/**
 * Guarda fotos e logos em public/uploads, já redimensionados
 * (para as páginas carregarem depressa nos telemóveis).
 */
class ImageService
{
    public const PHOTO_SIZE = 400;   // foto: quadrado 400x400
    public const LOGO_MAX   = 256;   // logo: cabe numa caixa 256x256

    public function storePhoto(UploadedFile $file): string
    {
        return $this->store($file, 'players', true);
    }

    public function storeLogo(UploadedFile $file): string
    {
        return $this->store($file, 'teams', false);
    }

    public function delete(?string $path): void
    {
        if ($path && str_starts_with($path, 'uploads/') && ! str_contains($path, '..')) {
            File::delete(public_path($path));
        }
    }

    private function store(UploadedFile $file, string $folder, bool $square): string
    {
        $dir = "uploads/{$folder}";
        File::ensureDirectoryExists(public_path($dir));

        $source = extension_loaded('gd') ? $this->open($file) : null;

        // Sem a extensão GD (ou ficheiro ilegível): guarda o original tal como veio.
        if ($source === null) {
            $name = Str::uuid() . '.' . $file->extension();
            $file->move(public_path($dir), $name);

            return "{$dir}/{$name}";
        }

        $name   = Str::uuid() . ($square ? '.jpg' : '.png');
        $target = public_path("{$dir}/{$name}");

        $square ? $this->savePhoto($source, $target) : $this->saveLogo($source, $target);

        return "{$dir}/{$name}";
    }

    private function open(UploadedFile $file): ?\GdImage
    {
        $data  = @file_get_contents($file->getRealPath());
        $image = $data ? @imagecreatefromstring($data) : false;

        if (! $image) {
            return null;
        }

        // Corrige a rotação das fotos tiradas com o telemóvel.
        if (function_exists('exif_read_data') && in_array($file->getMimeType(), ['image/jpeg', 'image/jpg'], true)) {
            $exif  = @exif_read_data($file->getRealPath());
            $angle = match ($exif['Orientation'] ?? 1) {
                3 => 180,
                6 => -90,
                8 => 90,
                default => 0,
            };

            if ($angle !== 0) {
                $image = imagerotate($image, $angle, 0) ?: $image;
            }
        }

        return $image;
    }

    /** Recorta ao centro em quadrado e reduz. */
    private function savePhoto(\GdImage $src, string $target): void
    {
        $w    = imagesx($src);
        $h    = imagesy($src);
        $side = min($w, $h);
        $size = min(self::PHOTO_SIZE, $side);

        $dst = imagecreatetruecolor($size, $size);
        imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
        imagecopyresampled($dst, $src, 0, 0, intdiv($w - $side, 2), intdiv($h - $side, 2), $size, $size, $side, $side);

        imagejpeg($dst, $target, 85);
    }

    /** Reduz mantendo a proporção e a transparência. */
    private function saveLogo(\GdImage $src, string $target): void
    {
        $w     = imagesx($src);
        $h     = imagesy($src);
        $scale = min(self::LOGO_MAX / $w, self::LOGO_MAX / $h, 1);
        $nw    = max(1, (int) round($w * $scale));
        $nh    = max(1, (int) round($h * $scale));

        $dst = imagecreatetruecolor($nw, $nh);
        imagealphablending($dst, false);
        imagesavealpha($dst, true);
        imagefill($dst, 0, 0, imagecolorallocatealpha($dst, 0, 0, 0, 127));
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);

        imagepng($dst, $target, 6);
    }
}
