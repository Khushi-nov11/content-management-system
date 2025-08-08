<?php

namespace App\Helpers;

use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class FileUploadHelper
{
    /**
     * Upload a standard file from request and return its relative storage path.
     */
    public static function uploadFile(Request $request, string $field, string $path = 'uploads'): ?string
    {
        $normalizedField = str_replace(['[', ']'], ['.', ''], $field);
        $file = Arr::get($request->allFiles(), $normalizedField);

        if ($file instanceof UploadedFile && $file->isValid()) {
            return $file->store($path, 'public');
        }

        return null;
    }

    /**
     * Upload a base64-encoded file and return its relative storage path.
     */
    public static function uploadBase64File(string $base64String, string $path = 'uploads'): ?string
    {
        if (preg_match('/^data:(.*?);base64,(.*)$/', $base64String, $matches)) {
            $mimeType = $matches[1];
            $base64Data = $matches[2];

            Log::info('Base64 Upload - MIME Type:', ['type' => $mimeType]);

            $extension = self::getExtensionFromMimeType($mimeType);

            if (!$extension) {
                Log::error('Unsupported MIME type:', ['type' => $mimeType]);
                return null;
            }

            $filename = time() . '_' . Str::random(20) . '.' . $extension;
            $filePath = $path . '/' . $filename;

            $decoded = base64_decode($base64Data, true);
            if ($decoded === false) {
                Log::error('Base64 decode failed');
                return null;
            }

            Storage::disk('public')->put($filePath, $decoded);

            return $filePath;
        }

        Log::error('Invalid base64 format');
        return null;
    }

    /**
     * Upload multiple base64 files.
     */
    public static function uploadBase64Files(array $base64Array, string $path = 'uploads'): array
    {
        $paths = [];

        foreach ($base64Array as $base64File) {
            $uploaded = self::uploadBase64File($base64File, $path);
            if ($uploaded) {
                $paths[] = $uploaded;
            }
        }

        return $paths;
    }

    /**
     * Get full URL for a stored file.
     */
    public static function getFileUrl(?string $relativePath): ?string
    {
        return $relativePath ? asset('storage/' . ltrim($relativePath, '/')) : null;
    }

    /**
     * Delete a file from public storage.
     */
    public static function deleteFile(?string $filePath): void
    {
        if ($filePath) {
            $cleanPath = str_replace(asset('storage') . '/', '', $filePath);
            $cleanPath = ltrim(str_replace('storage/', '', $cleanPath), '/');

            if (Storage::disk('public')->exists($cleanPath)) {
                Storage::disk('public')->delete($cleanPath);
            }
        }
    }

    /**
     * Map of MIME types to extensions.
     */
    private static function getExtensionFromMimeType(string $mimeType): ?string
    {
        $mimeMap = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            'image/gif' => 'gif',
            'image/svg+xml' => 'svg',
            'video/mp4' => 'mp4',
            'video/x-msvideo' => 'avi',
            'video/x-flv' => 'flv',
            'video/x-matroska' => 'mkv',
            'video/webm' => 'webm',
            'video/quicktime' => 'mov',
            'audio/mpeg' => 'mp3',
           
        ];

        return $mimeMap[$mimeType] ?? null;
    }

    /**
     * Handle single or multiple file uploads (UploadedFile or base64).
     */
    public static function handleFileUpload(Request $request, string $field, string $folder): array
    {
        $input = $request->$field;

        // Normalize to array for consistent handling
        $items = is_array($input) ? $input : [$input];

        $files = [];

        foreach ($items as $item) {
            if (is_string($item) && preg_match('/^data:(.*?);base64,/', $item)) {
                $filePath = self::uploadBase64File($item, $folder);
                $mimeType = explode(';', explode(':', $item)[1])[0] ?? null;
            } elseif ($item instanceof UploadedFile && $item->isValid()) {
                $filePath = $item->store($folder, 'public');
                $mimeType = $item->getMimeType();
            } else {
                $filePath = null;
                $mimeType = null;
            }

            if ($filePath) {
                $files[] = [
                    'path' =>  $filePath,
                    'path' => self::getFileUrl($filePath), // full URL
                    'type' => pathinfo($filePath, PATHINFO_EXTENSION),
                    'mime' => $mimeType,
                ];
            }
        }

        return $files;
    }


}
