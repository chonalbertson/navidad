<?php

namespace App\Services;

use App\Models\Event;
use App\Models\EventMedia;
use App\Models\Family;
use App\Models\FamilyMember;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Throwable;

class MediaService
{
    public const DEFAULT_DISK = 'local';

    public const MAX_IMAGE_BYTES = 8 * 1024 * 1024; // 8 MB

    /**
     * @var array<int, string>
     */
    public const ALLOWED_IMAGE_MIMES = [
        'image/jpeg',
        'image/png',
        'image/webp',
        'image/gif',
    ];

    public function __construct(
        protected AuditService $auditService,
    ) {}

    /**
     * Validate uploaded image MIME type and maximum byte size.
     */
    public function validateImageFile(UploadedFile $file, int $maxBytes = self::MAX_IMAGE_BYTES): void
    {
        $mimeType = (string) ($file->getMimeType() ?: $file->getClientMimeType());

        if (! in_array($mimeType, self::ALLOWED_IMAGE_MIMES, true)) {
            throw new InvalidArgumentException(
                "Formato de imagen no permitido ({$mimeType}). Solo se aceptan JPEG, PNG, WEBP y GIF."
            );
        }

        $size = (int) $file->getSize();
        if ($size <= 0 || $size > $maxBytes) {
            throw new InvalidArgumentException(
                'El tamaño de la imagen excede el límite permitido de '.round($maxBytes / (1024 * 1024), 1).' MB.'
            );
        }
    }

    /**
     * Upload and store a private event memory photo or gallery asset under `families/{family_id}/events/{event_id}/gallery`.
     *
     * @param  array<string, mixed>  $metadata
     */
    public function uploadEventMedia(
        Event $event,
        UploadedFile $file,
        array $metadata = [],
        ?User $user = null,
        ?FamilyMember $member = null,
    ): EventMedia {
        $this->validateImageFile($file);

        if ($user !== null && ! $user->canAccessFamily($event->family_id)) {
            throw new AuthorizationException('No tiene acceso a la familia de este evento.');
        }

        if ($member !== null && $member->family_id !== $event->family_id) {
            throw new AuthorizationException('El integrante no pertenece a la familia de este evento.');
        }

        $disk = (string) ($metadata['disk'] ?? self::DEFAULT_DISK);
        $extension = strtolower($file->getClientOriginalExtension() ?: 'jpg');
        $uuid = (string) Str::uuid();
        $baseDir = "families/{$event->family_id}/events/{$event->id}/gallery";
        $storedPath = $this->compressAndStoreImage($file, $baseDir, $uuid, $disk, 1280, 80)
            ?? $file->storeAs($baseDir, "{$uuid}.{$extension}", $disk);

        if ($storedPath === false) {
            throw new InvalidArgumentException('No se pudo almacenar el archivo multimedia en el disco privado.');
        }

        $thumbnailRelativePath = "{$baseDir}/thumbs/{$uuid}.jpg";
        $thumbnailPath = $this->generateThumbnail($disk, $storedPath, $thumbnailRelativePath);

        $media = EventMedia::create([
            'family_id' => $event->family_id,
            'event_id' => $event->id,
            'uploaded_by_user_id' => $user?->id,
            'uploaded_by_member_id' => $member?->id,
            'media_type' => (string) ($metadata['media_type'] ?? 'photo'),
            'title' => isset($metadata['title']) ? trim((string) $metadata['title']) : null,
            'disk' => $disk,
            'file_path' => $storedPath,
            'thumbnail_path' => $thumbnailPath,
            'mime_type' => (string) ($file->getMimeType() ?: 'image/jpeg'),
            'file_size' => (int) $file->getSize(),
            'is_private' => (bool) ($metadata['is_private'] ?? true),
        ]);

        $this->auditService->log(
            action: 'event_media.uploaded',
            auditable: $media,
            newValues: [
                'event_id' => $event->id,
                'file_path' => $storedPath,
                'file_size' => $media->file_size,
            ],
            familyId: $event->family_id,
            userId: $user?->id,
            familyMemberId: $member?->id,
        );

        return $media;
    }

    /**
     * Store a private profile photo for a family member.
     */
    public function uploadMemberPhoto(FamilyMember $member, UploadedFile $file, ?User $user = null): string
    {
        $this->validateImageFile($file);

        if ($user !== null && ! $user->canAccessFamily($member->family_id)) {
            throw new AuthorizationException('No tiene permiso para modificar fotos de esta familia.');
        }

        $extension = strtolower($file->getClientOriginalExtension() ?: 'jpg');
        $baseDir = "families/{$member->family_id}/members/{$member->id}";
        $uuid = (string) Str::uuid();

        $storedPath = $this->compressAndStoreImage($file, $baseDir, $uuid, self::DEFAULT_DISK)
            ?? $file->storeAs($baseDir, "{$uuid}.{$extension}", self::DEFAULT_DISK);

        if ($storedPath === false) {
            throw new InvalidArgumentException('No se pudo guardar la fotografía del integrante.');
        }

        if (! empty($member->photo_path) && Storage::disk(self::DEFAULT_DISK)->exists($member->photo_path)) {
            Storage::disk(self::DEFAULT_DISK)->delete($member->photo_path);
        }

        $member->update(['photo_path' => $storedPath]);

        return $storedPath;
    }

    /**
     * Automatically resize and compress an uploaded image to JPEG using GD.
     */
    protected function compressAndStoreImage(
        UploadedFile $file,
        string $baseDir,
        string $uuid,
        string $disk = self::DEFAULT_DISK,
        int $maxDimension = 720,
        int $quality = 78,
    ): ?string {
        if (! function_exists('imagecreatefromstring') || ! function_exists('imagejpeg')) {
            return null;
        }

        $realPath = $file->getRealPath();
        if ($realPath === false || ! is_file($realPath)) {
            return null;
        }

        $raw = @file_get_contents($realPath);
        if ($raw === false) {
            return null;
        }

        $src = @imagecreatefromstring($raw);
        if ($src === false) {
            return null;
        }

        try {
            $origW = imagesx($src);
            $origH = imagesy($src);
            if ($origW <= 0 || $origH <= 0) {
                return null;
            }

            $scale = min(1.0, $maxDimension / max($origW, $origH));
            $targetW = max(1, (int) round($origW * $scale));
            $targetH = max(1, (int) round($origH * $scale));

            $dst = imagecreatetruecolor($targetW, $targetH);
            if ($dst === false) {
                return null;
            }

            $white = imagecolorallocate($dst, 255, 255, 255);
            if ($white !== false) {
                imagefill($dst, 0, 0, $white);
            }

            imagecopyresampled($dst, $src, 0, 0, 0, 0, $targetW, $targetH, $origW, $origH);

            ob_start();
            imagejpeg($dst, null, $quality);
            $jpegBytes = ob_get_clean();
            imagedestroy($dst);

            if (! is_string($jpegBytes) || $jpegBytes === '') {
                return null;
            }

            $relativePath = "{$baseDir}/{$uuid}.jpg";
            Storage::disk($disk)->put($relativePath, $jpegBytes);

            return $relativePath;
        } catch (Throwable) {
            return null;
        } finally {
            imagedestroy($src);
        }
    }

    /**
     * Store a private logo or cover image for a family.
     */
    public function uploadFamilyAsset(
        Family $family,
        UploadedFile $file,
        string $assetType = 'logo',
        ?User $user = null,
    ): string {
        $this->validateImageFile($file);

        if ($user !== null && ! $user->canAccessFamily($family->id)) {
            throw new AuthorizationException('No tiene permiso para actualizar recursos de esta familia.');
        }

        $extension = strtolower($file->getClientOriginalExtension() ?: 'jpg');
        $baseDir = "families/{$family->id}/branding";
        $filename = "{$assetType}-".Str::uuid().".{$extension}";
        $storedPath = $file->storeAs($baseDir, $filename, self::DEFAULT_DISK);

        if ($storedPath === false) {
            throw new InvalidArgumentException('No se pudo almacenar la imagen de la familia.');
        }

        $column = $assetType === 'cover' ? 'cover_photo_path' : 'logo_path';
        $family->update([$column => $storedPath]);

        return $storedPath;
    }

    /**
     * Verify tenant authorization before streaming or downloading a private EventMedia file.
     *
     * @throws AuthorizationException
     */
    public function assertCanAccessMedia(
        EventMedia $media,
        ?User $user = null,
        ?int $participantFamilyId = null,
    ): void {
        if ($user !== null && $user->canAccessFamily($media->family_id)) {
            return;
        }

        if ($participantFamilyId !== null && $participantFamilyId === (int) $media->family_id) {
            return;
        }

        throw new AuthorizationException('No tiene autorización para acceder a este archivo privado familiar.');
    }

    /**
     * Delete an EventMedia record and its underlying files from storage.
     */
    public function deleteEventMedia(EventMedia $media, ?User $user = null): void
    {
        if ($user !== null && ! $user->canAccessFamily($media->family_id)) {
            throw new AuthorizationException('No tiene autorización para eliminar archivos de esta familia.');
        }

        $disk = $media->disk ?: self::DEFAULT_DISK;

        if (! empty($media->file_path) && Storage::disk($disk)->exists($media->file_path)) {
            Storage::disk($disk)->delete($media->file_path);
        }

        if (! empty($media->thumbnail_path) && Storage::disk($disk)->exists($media->thumbnail_path)) {
            Storage::disk($disk)->delete($media->thumbnail_path);
        }

        $familyId = $media->family_id;
        $oldValues = $media->toArray();
        $media->delete();

        $this->auditService->log(
            action: 'event_media.deleted',
            oldValues: $oldValues,
            familyId: $familyId,
            userId: $user?->id,
        );
    }

    /**
     * Generate a resized JPEG thumbnail using GD when available.
     */
    protected function generateThumbnail(
        string $disk,
        string $sourceRelativePath,
        string $thumbRelativePath,
        int $maxWidth = 480,
        int $maxHeight = 480,
    ): ?string {
        if (! extension_loaded('gd')) {
            return null;
        }

        try {
            $rawContents = Storage::disk($disk)->get($sourceRelativePath);
            if ($rawContents === null || $rawContents === '') {
                return null;
            }

            $sourceImage = @imagecreatefromstring($rawContents);
            if ($sourceImage === false) {
                return null;
            }

            $srcWidth = imagesx($sourceImage);
            $srcHeight = imagesy($sourceImage);

            if ($srcWidth <= 0 || $srcHeight <= 0) {
                imagedestroy($sourceImage);

                return null;
            }

            $ratio = min($maxWidth / $srcWidth, $maxHeight / $srcHeight, 1.0);
            $targetWidth = max(1, (int) round($srcWidth * $ratio));
            $targetHeight = max(1, (int) round($srcHeight * $ratio));

            $thumbImage = imagecreatetruecolor($targetWidth, $targetHeight);
            if ($thumbImage === false) {
                imagedestroy($sourceImage);

                return null;
            }

            imagecopyresampled(
                $thumbImage,
                $sourceImage,
                0,
                0,
                0,
                0,
                $targetWidth,
                $targetHeight,
                $srcWidth,
                $srcHeight
            );

            ob_start();
            imagejpeg($thumbImage, null, 82);
            $jpegBinary = ob_get_clean();

            imagedestroy($thumbImage);
            imagedestroy($sourceImage);

            if (is_string($jpegBinary) && $jpegBinary !== '') {
                Storage::disk($disk)->put($thumbRelativePath, $jpegBinary);

                return $thumbRelativePath;
            }
        } catch (Throwable) {
            return null;
        }

        return null;
    }
}
