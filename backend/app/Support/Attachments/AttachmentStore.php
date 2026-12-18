<?php

namespace App\Support\Attachments;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Enregistre une pièce jointe sur le disque privé (§21 « contrôle des fichiers téléversés ») :
 * - images (PNG, JPEG, WebP) décodées puis réencodées en WebP : métadonnées et contenu caché supprimés ;
 * - PDF et texte vérifiés sur leur contenu réel, puis gardés tels quels et toujours servis en téléchargement.
 * Limites provisoires (§27, à confirmer) : 5 Mo par fichier, 3 fichiers par élément.
 */
class AttachmentStore
{
    public const MAX_KB = 5120;

    public const MAX_PER_ITEM = 3;

    private const MAX_IMAGE_SIDE = 2560;

    /** Règles de validation d'un fichier. */
    public static function rules(): array
    {
        return ['required', 'file', 'max:'.self::MAX_KB, 'mimes:png,jpg,jpeg,webp,pdf,txt'];
    }

    public static function disk(): string
    {
        return (string) config('filesystems.attachments_disk', 'local');
    }

    public function attach(Model $attachable, User $uploader, UploadedFile $file): Attachment
    {
        return DB::transaction(function () use ($attachable, $uploader, $file) {
            // Verrou sur l'élément : deux envois simultanés ne dépassent pas la limite.
            $attachable->newQuery()->whereKey($attachable->getKey())->lockForUpdate()->first();
            $count = Attachment::query()->where('attachable_type', $attachable->getMorphClass())->where('attachable_id', $attachable->getKey())->count();
            if ($count >= self::MAX_PER_ITEM) {
                throw ValidationException::withMessages(['file' => __('validation.attachments_limit', ['max' => self::MAX_PER_ITEM])]);
            }

            [$bytes, $mime, $extension] = $this->sanitize($file);
            $path = 'attachments/'.$attachable->getMorphClass().'/'.Str::uuid().'.'.$extension;
            Storage::disk(self::disk())->put($path, $bytes);
            DB::afterRollBack(fn () => Storage::disk(self::disk())->delete($path));

            $attachment = new Attachment;
            $attachment->forceFill([
                'attachable_type' => $attachable->getMorphClass(),
                'attachable_id' => $attachable->getKey(),
                'uploader_id' => $uploader->id,
                'path' => $path,
                'original_name' => self::cleanName($file->getClientOriginalName(), $extension),
                'mime' => $mime,
                'size' => strlen($bytes),
            ])->save();

            return $attachment;
        });
    }

    /** Supprime les fichiers donnés du disque privé (après suppression des lignes). */
    public static function deleteFiles(iterable $paths): void
    {
        foreach ($paths as $path) {
            Storage::disk(self::disk())->delete($path);
        }
    }

    /** @return array{0: string, 1: string, 2: string} contenu, type MIME, extension */
    private function sanitize(UploadedFile $file): array
    {
        $content = (string) file_get_contents($file->getRealPath());
        $detected = (new \finfo(FILEINFO_MIME_TYPE))->buffer($content) ?: '';

        if (in_array($detected, ['image/png', 'image/jpeg', 'image/webp'], true)) {
            return [$this->reencode($content), 'image/webp', 'webp'];
        }
        if ($detected === 'application/pdf' && str_starts_with($content, '%PDF-')) {
            return [$content, 'application/pdf', 'pdf'];
        }
        if ($detected === 'text/plain' && mb_check_encoding($content, 'UTF-8')) {
            return [$content, 'text/plain', 'txt'];
        }

        throw ValidationException::withMessages(['file' => __('validation.attachment_type')]);
    }

    private function reencode(string $content): string
    {
        $source = @imagecreatefromstring($content);
        if ($source === false) {
            throw ValidationException::withMessages(['file' => __('validation.attachment_type')]);
        }
        $width = imagesx($source);
        $height = imagesy($source);
        $ratio = min(1, self::MAX_IMAGE_SIDE / max($width, $height));
        $w = max(1, (int) round($width * $ratio));
        $h = max(1, (int) round($height * $ratio));
        $target = imagecreatetruecolor($w, $h);
        imagealphablending($target, false);
        imagesavealpha($target, true);
        imagecopyresampled($target, $source, 0, 0, 0, 0, $w, $h, $width, $height);

        ob_start();
        imagewebp($target, null, 85);
        $bytes = (string) ob_get_clean();
        imagedestroy($source);
        imagedestroy($target);

        return $bytes;
    }

    private static function cleanName(string $name, string $extension): string
    {
        $base = pathinfo($name, PATHINFO_FILENAME);
        $base = trim((string) preg_replace('/[^\pL\pN ._-]+/u', '_', $base), ' ._');

        return Str::limit($base !== '' ? $base : 'fichier', 100, '').'.'.$extension;
    }
}
