<?php

namespace App\Support\Media;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Enregistre une image téléversée (icône, avatar).
 * L'image est décodée puis RÉENCODÉE en WebP carré : les métadonnées (EXIF, GPS) et tout contenu
 * caché dans le fichier d'origine sont supprimés (§21 « contrôle des fichiers téléversés »).
 */
class ImageStore
{
    /** Règles de validation communes : 2 Mo maximum (décision Q12). */
    public static function rules(): array
    {
        return ['image', 'mimes:png,jpg,jpeg,webp', 'max:2048', 'dimensions:min_width=64,min_height=64,max_width=4096,max_height=4096'];
    }

    public function store(UploadedFile $file, string $directory, int $size = 512): string
    {
        $source = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));
        if ($source === false) {
            throw ValidationException::withMessages(['image' => __('validation.image', ['attribute' => 'image'])]);
        }

        $width = imagesx($source);
        $height = imagesy($source);
        $side = min($width, $height);
        $target = imagecreatetruecolor($size, $size);
        imagealphablending($target, false);
        imagesavealpha($target, true);
        imagefill($target, 0, 0, imagecolorallocatealpha($target, 0, 0, 0, 127));
        // Recadrage centré au carré, puis redimensionnement.
        imagecopyresampled($target, $source, 0, 0, intdiv($width - $side, 2), intdiv($height - $side, 2), $size, $size, $side, $side);

        ob_start();
        imagewebp($target, null, 85);
        $bytes = (string) ob_get_clean();
        imagedestroy($source);
        imagedestroy($target);

        $path = trim($directory, '/').'/'.Str::uuid().'.webp';
        Storage::disk(config('filesystems.media_disk'))->put($path, $bytes, ['visibility' => 'public']);

        return $path;
    }

    public function delete(?string $path): void
    {
        if ($path) {
            Storage::disk(config('filesystems.media_disk'))->delete($path);
        }
    }

    public static function url(?string $path): ?string
    {
        return $path ? Storage::disk(config('filesystems.media_disk'))->url($path) : null;
    }
}
