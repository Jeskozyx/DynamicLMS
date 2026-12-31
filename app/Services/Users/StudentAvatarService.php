<?php

namespace App\Services\Users;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class StudentAvatarService
{
    private const DISK = 'public';

    private const DIR = 'avatars';

    private ?bool $hasAvatarColumns = null;

    /**
     * Return resolved avatar URL and framing metadata for a user.
     *
     * @return array{has_photo: bool, url: ?string, frame_style: string, zoom: int, pos_y: int}
     */
    public function forUser(User $user): array
    {
        $record = $this->readRecord($user);
        $path = $record['path'];

        if ($path === null || ! Storage::disk(self::DISK)->exists($path)) {
            return [
                'has_photo' => false,
                'url' => null,
                'frame_style' => 'framed',
                'zoom' => 100,
                'pos_y' => 20,
            ];
        }

        $version = (string) ($record['updated_at'] ?? Storage::disk(self::DISK)->lastModified($path));

        return [
            'has_photo' => true,
            'url' => route('media.avatar', ['user' => $user->id, 'v' => $version]),
            'frame_style' => $this->normalizeFrameStyle($record['frame_style'] ?? 'framed'),
            'zoom' => $this->normalizeZoom((int) ($record['zoom'] ?? 100)),
            'pos_y' => $this->normalizePosY((int) ($record['pos_y'] ?? 20)),
        ];
    }

    public function __construct(
        private readonly ?BackgroundRemovalService $bgRemoval = null
    ) {}

    /**
     * Store a newly uploaded student portrait image and clean up any previous file.
     *
     * @return array{has_photo: bool, url: ?string, frame_style: string, zoom: int, pos_y: int, bg_removed: bool, bg_warning: ?string}
     */
    public function storeUpload(
        User $user,
        UploadedFile $file,
        ?string $frameStyle = null,
        int $zoom = 100,
        int $posY = 20,
        bool $removeBackground = false
    ): array {
        $previous = $this->readRecord($user);
        $ext = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: 'jpg');
        if (! in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            $ext = 'jpg';
        }

        $stamp = (string) now()->timestamp;
        $storedPath = null;
        $bgRemoved = false;
        $bgWarning = null;

        if ($removeBackground) {
            $bgResult = $this->tryStoreCutout($user, $file, $stamp);
            if ($bgResult['stored_path'] !== null) {
                $storedPath = $bgResult['stored_path'];
                $bgRemoved = true;
            } else {
                $bgWarning = $bgResult['warning'];
            }
        }

        if ($storedPath === null) {
            $filename = sprintf('student-%d-%s.%s', $user->id, $stamp, $ext);
            $storedPath = Storage::disk(self::DISK)->putFileAs(self::DIR, $file, $filename) ?: null;
        }

        $resolvedFrame = $bgRemoved
            ? 'cutout'
            : ($frameStyle !== null
                ? $this->normalizeFrameStyle($frameStyle)
                : ($ext === 'png' ? 'cutout' : 'framed'));

        if ($previous['path'] !== null && $previous['path'] !== $storedPath) {
            Storage::disk(self::DISK)->delete($previous['path']);
        }

        $meta = [
            'frame_style' => $resolvedFrame,
            'zoom' => $this->normalizeZoom($zoom),
            'pos_y' => $this->normalizePosY($posY),
            'updated_at' => $stamp,
        ];

        $this->persistRecord($user, $storedPath, $meta);

        return array_merge(
            $this->forUser($user->fresh() ?? $user),
            [
                'bg_removed' => $bgRemoved,
                'bg_warning' => $bgWarning,
            ]
        );
    }

    /**
     * Attempt background removal via Python rembg into a clean transparent PNG stored on public disk.
     *
     * @return array{stored_path: ?string, warning: ?string}
     */
    private function tryStoreCutout(User $user, UploadedFile $file, string $stamp): array
    {
        $realInput = $file->getRealPath();
        if (! is_string($realInput) || $realInput === '' || ! is_file($realInput)) {
            return [
                'stored_path' => null,
                'warning' => 'Berkas sementara foto tidak dapat dibaca untuk hapus background. Foto asli tetap disimpan.',
            ];
        }

        $tmpDir = storage_path('app/private/tmp-rembg');
        if (! is_dir($tmpDir)) {
            @mkdir($tmpDir, 0755, true);
        }

        $ext = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: 'jpg');
        if (! in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true)) {
            $ext = 'jpg';
        }

        $nonce = bin2hex(random_bytes(4));
        $tmpIn = $tmpDir.DIRECTORY_SEPARATOR.sprintf('input-%d-%s-%s.%s', $user->id, $stamp, $nonce, $ext);
        $tmpOut = $tmpDir.DIRECTORY_SEPARATOR.sprintf('cutout-%d-%s-%s.png', $user->id, $stamp, $nonce);

        try {
            if (! @copy($realInput, $tmpIn)) {
                $tmpIn = $realInput;
            }

            $service = $this->bgRemoval ?? app(BackgroundRemovalService::class);
            $res = $service->removeBackground($tmpIn, $tmpOut);

            if (! $res['ok'] || ! is_file($tmpOut)) {
                return [
                    'stored_path' => null,
                    'warning' => $res['error'] ?? 'Hapus background otomatis tidak tersedia. Foto asli tetap disimpan.',
                ];
            }

            $bytes = file_get_contents($tmpOut);
            if ($bytes === false || $bytes === '') {
                return [
                    'stored_path' => null,
                    'warning' => 'Hasil gambar transparan kosong. Foto asli tetap disimpan.',
                ];
            }

            $targetPath = self::DIR.'/'.sprintf('student-%d-%s.png', $user->id, $stamp);
            Storage::disk(self::DISK)->put($targetPath, $bytes);

            return [
                'stored_path' => $targetPath,
                'warning' => null,
            ];
        } finally {
            if ($tmpIn !== $realInput && is_file($tmpIn)) {
                @unlink($tmpIn);
            }
            if (is_file($tmpOut)) {
                @unlink($tmpOut);
            }
        }
    }

    /**
     * Update only framing preferences (frame style, zoom, vertical focus) for an existing photo.
     *
     * @return array{has_photo: bool, url: ?string, frame_style: string, zoom: int, pos_y: int}
     */
    public function updateFraming(User $user, string $frameStyle, int $zoom, int $posY): array
    {
        $record = $this->readRecord($user);
        if ($record['path'] === null) {
            return $this->forUser($user);
        }

        $meta = [
            'frame_style' => $this->normalizeFrameStyle($frameStyle),
            'zoom' => $this->normalizeZoom($zoom),
            'pos_y' => $this->normalizePosY($posY),
            'updated_at' => (string) now()->timestamp,
        ];

        $this->persistRecord($user, $record['path'], $meta);

        return $this->forUser($user->fresh() ?? $user);
    }

    /**
     * Delete the stored portrait photo and metadata for a user.
     */
    public function deletePhoto(User $user): void
    {
        $record = $this->readRecord($user);
        if ($record['path'] !== null) {
            Storage::disk(self::DISK)->delete($record['path']);
        }

        Storage::disk(self::DISK)->delete($this->metaFilePath($user->id));

        if ($this->hasAvatarDbColumns()) {
            $user->forceFill([
                'avatar_path' => null,
                'avatar_meta_json' => null,
            ])->save();
        }
    }

    /**
     * Resolve the public-disk relative path to stream for a user, or null when missing.
     */
    public function resolveFilePath(User $user): ?string
    {
        $record = $this->readRecord($user);
        if ($record['path'] === null || ! Storage::disk(self::DISK)->exists($record['path'])) {
            return null;
        }

        return $record['path'];
    }

    /**
     * @return array{path: ?string, frame_style: string, zoom: int, pos_y: int, updated_at: ?string}
     */
    private function readRecord(User $user): array
    {
        $dbPath = $user->getAttribute('avatar_path');
        $dbMeta = $user->getAttribute('avatar_meta_json');

        if (is_string($dbPath) && $dbPath !== '') {
            $meta = is_array($dbMeta) ? $dbMeta : [];

            return [
                'path' => $dbPath,
                'frame_style' => (string) ($meta['frame_style'] ?? 'framed'),
                'zoom' => (int) ($meta['zoom'] ?? 100),
                'pos_y' => (int) ($meta['pos_y'] ?? 20),
                'updated_at' => isset($meta['updated_at']) ? (string) $meta['updated_at'] : null,
            ];
        }

        // shortcut: fallback to per-user JSON metadata when DB migration has not been executed yet on local machine.
        $metaPath = $this->metaFilePath($user->id);
        if (Storage::disk(self::DISK)->exists($metaPath)) {
            $decoded = json_decode((string) Storage::disk(self::DISK)->get($metaPath), true);
            if (is_array($decoded) && ! empty($decoded['path']) && is_string($decoded['path'])) {
                return [
                    'path' => $decoded['path'],
                    'frame_style' => (string) ($decoded['frame_style'] ?? 'framed'),
                    'zoom' => (int) ($decoded['zoom'] ?? 100),
                    'pos_y' => (int) ($decoded['pos_y'] ?? 20),
                    'updated_at' => isset($decoded['updated_at']) ? (string) $decoded['updated_at'] : null,
                ];
            }
        }

        return [
            'path' => null,
            'frame_style' => 'framed',
            'zoom' => 100,
            'pos_y' => 20,
            'updated_at' => null,
        ];
    }

    /**
     * @param  array{frame_style: string, zoom: int, pos_y: int, updated_at: string}  $meta
     */
    private function persistRecord(User $user, ?string $path, array $meta): void
    {
        if ($this->hasAvatarDbColumns()) {
            $user->forceFill([
                'avatar_path' => $path,
                'avatar_meta_json' => $meta,
            ])->save();
        }

        if ($path !== null) {
            Storage::disk(self::DISK)->put(
                $this->metaFilePath($user->id),
                (string) json_encode(array_merge(['path' => $path], $meta))
            );
        }
    }

    private function metaFilePath(int $userId): string
    {
        return self::DIR.'/meta-'.$userId.'.json';
    }

    private function hasAvatarDbColumns(): bool
    {
        if ($this->hasAvatarColumns !== null) {
            return $this->hasAvatarColumns;
        }

        try {
            $this->hasAvatarColumns = Schema::hasColumns('users', ['avatar_path', 'avatar_meta_json']);
        } catch (\Throwable) {
            $this->hasAvatarColumns = false;
        }

        return $this->hasAvatarColumns;
    }

    private function normalizeFrameStyle(string $style): string
    {
        return in_array($style, ['framed', 'cutout'], true) ? $style : 'framed';
    }

    private function normalizeZoom(int $zoom): int
    {
        return max(100, min(160, $zoom));
    }

    private function normalizePosY(int $posY): int
    {
        return max(0, min(100, $posY));
    }
}
