<?php

namespace App\Models\Concerns;

/**
 * Resolves a model's `image_path` to a public URL, falling back to the
 * branded placeholder. Replaces the copy-pasted logic that used to live in
 * several Blade views.
 */
trait HasImageUrl
{
    public function getHasImageAttribute(): bool
    {
        $path = $this->image_path;

        if (! $path || ! $this->isSafeImagePath($path)) {
            return false;
        }

        return str_starts_with($path, 'http://')
            || str_starts_with($path, 'https://')
            || file_exists(storage_path('app/public/'.$path));
    }

    public function getImageUrlAttribute(): string
    {
        if (! $this->has_image) {
            return asset('images/placeholder-product.svg');
        }

        return (str_starts_with($this->image_path, 'http://') || str_starts_with($this->image_path, 'https://'))
            ? $this->image_path
            : asset('storage/'.$this->image_path);
    }

    private function isSafeImagePath(string $path): bool
    {
        $trimmed = trim($path);
        if ($trimmed === '' || str_contains($trimmed, "\0")) {
            return false;
        }

        if (str_starts_with($trimmed, 'http://') || str_starts_with($trimmed, 'https://')) {
            return filter_var($trimmed, FILTER_VALIDATE_URL) !== false;
        }

        if (str_starts_with($trimmed, '/') || str_starts_with($trimmed, '\\') || str_contains($trimmed, '\\')) {
            return false;
        }

        return ! str_contains($trimmed, '..') && ! str_contains($trimmed, ':');
    }
}
