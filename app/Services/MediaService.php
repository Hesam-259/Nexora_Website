<?php

namespace App\Services;

use App\Models\Media;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MediaService
{
    /**
     * Validate and store a public media file. Returns the Media model.
     * Throws \InvalidArgumentException on invalid files.
     */
    public function storeUpload(UploadedFile $file, string $kind = 'image', ?string $alt = null): Media
    {
        $config = config('nexora.uploads');
        $allowed = $kind === 'document' ? $config['document_mimes'] : $config['image_mimes'];
        $maxKb = $kind === 'document' ? $config['max_document_kb'] : $config['max_image_kb'];

        $ext = strtolower($file->getClientOriginalExtension() ?: $file->extension() ?: '');
        $mime = (string) $file->getMimeType();

        if ($ext === 'svg' || $mime === 'image/svg+xml') {
            throw new \InvalidArgumentException('بارگذاری فایل SVG مجاز نیست.');
        }
        if (! in_array($ext, $allowed, true)) {
            throw new \InvalidArgumentException('فرمت فایل مجاز نیست.');
        }
        if ($kind === 'image' && ! str_starts_with($mime, 'image/')) {
            throw new \InvalidArgumentException('فایل انتخاب‌شده تصویر معتبر نیست.');
        }
        if ($file->getSize() > $maxKb * 1024) {
            throw new \InvalidArgumentException('حجم فایل بیش از حد مجاز است.');
        }

        $filename = Str::uuid()->toString().'.'.$ext;
        $dir = 'media/'.date('Y/m');
        $path = $file->storeAs($dir, $filename, 'public');

        return Media::create([
            'user_id' => Auth::id(),
            'disk' => 'public',
            'path' => $path,
            'filename' => $filename,
            'original_name' => mb_substr($file->getClientOriginalName(), 0, 250),
            'mime' => $mime,
            'size' => $file->getSize(),
            'alt' => $alt,
            'title' => pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME),
        ]);
    }

    /**
     * Store a private support attachment. Returns [path, original_name, size, mime].
     */
    public function storeAttachment(UploadedFile $file): array
    {
        $config = config('nexora.uploads');
        $ext = strtolower($file->getClientOriginalExtension() ?: '');
        $mime = (string) $file->getMimeType();

        if ($ext === 'svg' || $mime === 'image/svg+xml') {
            throw new \InvalidArgumentException('فرمت فایل پیوست مجاز نیست.');
        }
        if (! in_array($ext, $config['attachment_mimes'], true)) {
            throw new \InvalidArgumentException('فرمت فایل پیوست مجاز نیست.');
        }
        if ($file->getSize() > $config['max_attachment_kb'] * 1024) {
            throw new \InvalidArgumentException('حجم پیوست بیش از حد مجاز است.');
        }
        $allowedMimes = ['application/pdf', 'application/zip', 'text/plain', 'text/csv', 'application/octet-stream', 'application/x-zip-compressed'];
        if (! str_starts_with($mime, 'image/') && ! in_array($mime, $allowedMimes, true)) {
            throw new \InvalidArgumentException('نوع فایل پیوست مجاز نیست.');
        }
        if (str_starts_with($mime, 'image/') && ! in_array($mime, ['image/jpeg', 'image/png', 'image/webp', 'image/gif'], true)) {
            throw new \InvalidArgumentException('نوع تصویر پیوست مجاز نیست.');
        }

        $filename = Str::uuid()->toString().'.'.$ext;
        $path = $file->storeAs('attachments/'.date('Y/m'), $filename, 'local');

        return [
            'path' => $path,
            'name' => mb_substr($file->getClientOriginalName(), 0, 200),
            'size' => $file->getSize(),
            'mime' => $mime,
        ];
    }

    public function delete(Media $media): void
    {
        Storage::disk($media->disk)->delete($media->path);
        $media->delete();
    }
}
