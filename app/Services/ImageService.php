<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Laravel\Facades\Image;

class ImageService
{
    const MAX_WIDTH = 1200;
    const THUMB_WIDTH = 400;
    const QUALITY = 80;

    public function upload(UploadedFile $file, string $directory = 'listings'): array
    {
        $filename = Str::uuid() . '.jpg';
        $thumbFilename = 'thumb_' . $filename;

        // Compress and resize main image
        $image = Image::read($file->getPathname());
        if ($image->width() > self::MAX_WIDTH) {
            $image->scaleDown(width: self::MAX_WIDTH);
        }
        $encoded = $image->toJpeg(self::QUALITY);

        // Generate thumbnail
        $thumb = Image::read($file->getPathname());
        $thumb->scaleDown(width: self::THUMB_WIDTH);
        $thumbEncoded = $thumb->toJpeg(self::QUALITY);

        // Store files
        $path = "{$directory}/{$filename}";
        $thumbPath = "{$directory}/{$thumbFilename}";

        Storage::disk(config('filesystems.default'))->put($path, (string) $encoded);
        Storage::disk(config('filesystems.default'))->put($thumbPath, (string) $thumbEncoded);

        return [
            'image_url' => Storage::url($path),
            'thumbnail_url' => Storage::url($thumbPath),
        ];
    }

    public function uploadVideo(UploadedFile $file, string $directory = 'listings/videos'): array
    {
        $filename = Str::uuid() . '.' . $file->getClientOriginalExtension();
        $path = $file->storeAs($directory, $filename);

        return [
            'video_url' => Storage::url($path),
            'thumbnail_url' => null,
        ];
    }

    public function delete(string $url): bool
    {
        $path = str_replace(Storage::url(''), '', $url);
        return Storage::delete($path);
    }
}
