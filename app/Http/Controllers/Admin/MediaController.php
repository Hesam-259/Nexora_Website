<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Media;
use App\Services\AuditLogger;
use App\Services\MediaService;
use Illuminate\Http\Request;

class MediaController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(auth()->user()->hasPermission('content.manage'), 403);
        $query = Media::query();
        if ($q = trim((string) $request->get('q'))) {
            $query->where(fn ($s) => $s->where('title', 'like', "%{$q}%")->orWhere('original_name', 'like', "%{$q}%")->orWhere('alt', 'like', "%{$q}%"));
        }
        if ($request->get('type') === 'image') {
            $query->where('mime', 'like', 'image/%');
        } elseif ($request->get('type') === 'document') {
            $query->where('mime', 'not like', 'image/%');
        }
        $media = $query->latest()->paginate(24)->withQueryString();

        return view('admin.media.index', compact('media') + ['title' => 'کتابخانه رسانه']);
    }

    public function store(Request $request, MediaService $service)
    {
        abort_unless(auth()->user()->hasPermission('content.manage'), 403);
        $request->validate([
            'files' => ['required', 'array', 'max:10'],
            'files.*' => ['file', 'max:10240'],
            'kind' => ['required', 'in:image,document'],
            'alt' => ['nullable', 'string', 'max:255'],
        ], [], ['files' => 'فایل‌ها']);
        $uploaded = 0;
        foreach ($request->file('files', []) as $file) {
            try {
                $service->storeUpload($file, $request->input('kind', 'image'), $request->alt);
                $uploaded++;
            } catch (\InvalidArgumentException $e) {
                return back()->with('error', $e->getMessage());
            }
        }
        AuditLogger::log('media.upload', 'بارگذاری '.$uploaded.' فایل در کتابخانه رسانه');

        return back()->with('success', fa_num($uploaded).' فایل بارگذاری شد.');
    }

    public function update(Request $request, Media $medium)
    {
        abort_unless(auth()->user()->hasPermission('content.manage'), 403);
        $data = $request->validate(['alt' => ['nullable', 'string', 'max:255'], 'title' => ['nullable', 'string', 'max:255']]);
        $medium->update($data);
        AuditLogger::log('media.update', 'ویرایش اطلاعات رسانه: '.($medium->original_name ?: $medium->filename), $medium);

        return back()->with('success', 'اطلاعات فایل ذخیره شد.');
    }

    public function destroy(Media $medium, MediaService $service)
    {
        abort_unless(auth()->user()->hasPermission('content.manage'), 403);
        $name = $medium->original_name ?: $medium->filename;
        $service->delete($medium);
        AuditLogger::log('media.delete', 'حذف فایل رسانه: '.$name);

        return back()->with('success', 'فایل حذف شد.');
    }
}
