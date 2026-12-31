<?php

namespace App\Services;

use App\Models\Media;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MediaService
{
    private const ACTIVE_CONTENT_MIMES = [
        'image/svg+xml', 'text/html', 'application/xhtml+xml', 'text/x-php', 'application/x-php',
        'application/x-httpd-php', 'application/x-sh', 'application/javascript', 'text/javascript',
    ];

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

        $this->assertAllowed($ext, $mime, $allowed, (int) $maxKb, (int) $file->getSize());
        if ($kind === 'image' && ! str_starts_with($mime, 'image/')) {
            throw new \InvalidArgumentException('فایل انتخاب‌شده تصویر معتبر نیست.');
        }

        $filename = Str::uuid()->toString().'.'.$ext;
        $dir = 'media/'.date('Y/m');
        $path = $file->storeAs($dir, $filename, 'public');
        if (! $path) {
            throw new \RuntimeException('ذخیره فایل ناموفق بود.');
        }

        try {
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
        } catch (\Throwable $e) {
            // Never leave an orphan file when the database write fails.
            Storage::disk('public')->delete($path);
            throw $e;
        }
    }

    /**
     * Store a private support attachment. Returns [path, original_name, size, mime].
     */
    public function storeAttachment(UploadedFile $file): array
    {
        $config = config('nexora.uploads');
        $ext = strtolower($file->getClientOriginalExtension() ?: '');
        $mime = (string) $file->getMimeType();

        $this->assertAllowed($ext, $mime, $config['attachment_mimes'], (int) $config['max_attachment_kb'], (int) $file->getSize());

        $filename = Str::uuid()->toString().'.'.$ext;
        $path = $file->storeAs('attachments/'.date('Y/m'), $filename, 'local');
        if (! $path) {
            throw new \RuntimeException('ذخیره پیوست ناموفق بود.');
        }

        return [
            'path' => $path,
            'name' => mb_substr($file->getClientOriginalName(), 0, 200),
            'size' => $file->getSize(),
            'mime' => $mime,
        ];
    }

    /** Validate extension allowlist, detected MIME compatibility, active content and size. */
    private function assertAllowed(string $ext, string $mime, array $allowedExtensions, int $maxKb, int $size): void
    {
        if ($ext === 'svg' || in_array($mime, self::ACTIVE_CONTENT_MIMES, true)) {
            throw new \InvalidArgumentException('بارگذاری این نوع فایل مجاز نیست.');
        }
        if (! in_array($ext, $allowedExtensions, true)) {
            throw new \InvalidArgumentException('فرمت فایل مجاز نیست.');
        }
        $mimeMap = (array) config('nexora.uploads.mime_map', []);
        $expected = (array) ($mimeMap[$ext] ?? []);
        if ($expected === [] || ! in_array($mime, $expected, true)) {
            // Extension and real content type must agree (blocks MIME spoofing).
            throw new \InvalidArgumentException('نوع واقعی فایل با پسوند آن هم‌خوانی ندارد.');
        }
        if ($size > $maxKb * 1024) {
            throw new \InvalidArgumentException('حجم فایل بیش از حد مجاز است.');
        }
    }

    public function delete(Media $media): void
    {
        Storage::disk($media->disk)->delete($media->path);
        $media->delete();
    }
}
