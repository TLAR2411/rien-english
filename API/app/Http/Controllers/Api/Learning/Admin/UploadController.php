<?php

namespace App\Http\Controllers\Api\Learning\Admin;

use App\Http\Controllers\Concerns\ApiResponses;
use App\Http\Controllers\Controller;
use App\Http\Requests\Learning\UploadRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Laravel\Facades\Image;

/**
 * Saves an uploaded audio or image file and returns its URL.
 * Images are made smaller first (config learning.uploads.image_max_size / image_quality) and saved as WebP.
 */
class UploadController extends Controller
{
    use ApiResponses;

    public function __invoke(UploadRequest $request): JsonResponse
    {
        $type = $request->validated('type');
        $disk = config('learning.uploads.disk');
        $folder = config('learning.uploads.folder')."/{$type}/".now()->format('Y/m');

        $path = $type === 'image'
            ? $this->storeSmallerImage($request->file('file'), $folder, $disk)
            : $request->file('file')->store($folder, $disk);

        return $this->ok(['path' => $path, 'url' => Storage::disk($disk)->url($path)], code: 201);
    }

    /** Never bigger than the max size (small images keep their size), WebP. */
    private function storeSmallerImage(UploadedFile $file, string $folder, string $disk): string
    {
        // A big photo needs a lot of memory while it is resized (only for this request)
        ini_set('memory_limit', '512M');

        $max = config('learning.uploads.image_max_size');
        $image = Image::read($file->getRealPath())->scaleDown(width: $max, height: $max);
        $path = "{$folder}/".Str::random(40).'.webp';

        Storage::disk($disk)->put($path, (string) $image->toWebp(config('learning.uploads.image_quality')));

        return $path;
    }
}
