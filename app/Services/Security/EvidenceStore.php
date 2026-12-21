<?php

declare(strict_types=1);

namespace App\Services\Security;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Evidence Cyber Security disimpan di disk privat (`local`), bukan `public`: bukti bisa memuat data
 * sensitif (Pedoman BAB 08). File hanya diunduh lewat SecurityEvidenceController setelah otorisasi.
 */
final class EvidenceStore
{
    public const string DISK = 'local';

    public const int MAX_FILES = 10;

    public const int MAX_KILOBYTES = 10240;

    /** Ekstensi yang diterima validasi (gambar, PDF, teks/log). */
    public const string MIMES = 'jpg,jpeg,png,webp,gif,pdf,txt,log,csv,json';

    /**
     * @param  list<UploadedFile>  $files
     * @return list<string>|null null bila tidak ada file
     */
    public function store(array $files, string $folder): ?array
    {
        $paths = array_map(
            static fn (UploadedFile $file): string => $file->store("security/{$folder}", self::DISK),
            $files,
        );

        return $paths === [] ? null : $paths;
    }

    /**
     * @param  list<string>|null  $paths
     * @return list<array{name: string, url: string, is_image: bool}>
     */
    public function links(?array $paths, string $routeName, int $id): array
    {
        $links = [];

        foreach ($paths ?? [] as $index => $path) {
            $links[] = [
                'name' => basename($path),
                'url' => route($routeName, ['id' => $id, 'index' => $index]),
                'is_image' => (bool) preg_match('/\.(jpe?g|png|webp|gif)$/i', $path),
            ];
        }

        return $links;
    }

    /**
     * @param  list<string>|null  $paths
     */
    public function download(?array $paths, int $index): StreamedResponse
    {
        $path = ($paths ?? [])[$index] ?? null;
        $disk = Storage::disk(self::DISK);

        abort_if($path === null || ! $disk->exists($path), 404);

        return $disk->response($path);
    }

    /**
     * Aturan validasi untuk field file `$field` (array).
     *
     * @return array<string, list<string>>
     */
    public static function rules(string $field = 'evidence'): array
    {
        return [
            $field => ['nullable', 'array', 'max:'.self::MAX_FILES],
            "{$field}.*" => ['file', 'mimes:'.self::MIMES, 'max:'.self::MAX_KILOBYTES],
        ];
    }
}
