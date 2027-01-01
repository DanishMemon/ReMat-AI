<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class MaterialImageStore
{
    public const MAX_GALLERY_IMAGES = 8;

    public function sync(Model $record, Request $request, string $folder): void
    {
        if (
            ! $request->hasFile('featured_image')
            && ! $request->hasFile('gallery_images')
            && ! $request->boolean('remove_featured_image')
            && $request->input('remove_gallery_images', []) === []
        ) {
            return;
        }

        $featured = $record->featured_image_path;
        $gallery = array_values(array_filter($record->gallery_images ?? []));

        if ($request->boolean('remove_featured_image') && filled($featured)) {
            $this->delete($featured);
            $featured = null;
        }

        $featuredFile = $request->file('featured_image');

        if ($featuredFile instanceof UploadedFile) {
            if (filled($featured)) {
                $this->delete($featured);
            }

            $featured = $featuredFile->store($folder.'/'.$record->id, 'public');
        }

        $remove = $request->input('remove_gallery_images', []);

        if (is_array($remove)) {
            foreach ($remove as $path) {
                if (! is_string($path) || ! in_array($path, $gallery, true)) {
                    continue;
                }

                $this->delete($path);
                $gallery = array_values(array_filter($gallery, fn (string $item) => $item !== $path));
            }
        }

        foreach ($request->file('gallery_images', []) as $file) {
            if (! $file instanceof UploadedFile || count($gallery) >= self::MAX_GALLERY_IMAGES) {
                continue;
            }

            $gallery[] = $file->store($folder.'/'.$record->id, 'public');
        }

        $record->forceFill([
            'featured_image_path' => $featured,
            'gallery_images' => $gallery === [] ? null : $gallery,
        ])->save();
    }

    private function delete(?string $path): void
    {
        if (filled($path)) {
            Storage::disk('public')->delete($path);
        }
    }
}
