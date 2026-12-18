<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Models\PageRevision;
use App\Models\PageSection;
use App\Services\AuditLogger;
use App\Services\HtmlSanitizer;
use App\Support\SectionSchema;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PageController extends Controller
{
    public function index(Request $request)
    {
        $this->authorizePerm('content.manage');
        $query = Page::withCount('sections');
        if ($q = trim((string) $request->get('q'))) {
            $query->where(fn ($s) => $s->where('title', 'like', "%{$q}%")->orWhere('slug', 'like', "%{$q}%"));
        }
        $pages = $query->orderByDesc('is_system')->orderBy('title')->paginate(15)->withQueryString();

        return view('admin.pages.index', compact('pages') + ['title' => 'صفحات سایت']);
    }

    public function create()
    {
        $this->authorizePerm('content.manage');

        return view('admin.pages.form', ['page' => null, 'templates' => ['default' => 'پیش‌فرض (بلوکی)', 'landing' => 'صفحه فرود', 'legal' => 'حقوقی / متنی'], 'title' => 'افزودن صفحه']);
    }

    public function store(Request $request)
    {
        $this->authorizePerm('content.manage');
        $data = $this->validated($request);
        if (empty($data['slug'])) {
            $data['slug'] = $this->uniqueSlug($data['title']);
        }
        $data['author_id'] = auth()->id();
        if ($data['status'] === 'published' && empty($data['published_at'])) {
            $data['published_at'] = now();
        }
        $page = Page::create($data);
        $this->snapshot($page, 'ایجاد صفحه');
        AuditLogger::log('page.create', 'ایجاد صفحه '.$page->title, $page);

        return redirect()->route('admin.pages.edit', $page)->with('success', 'صفحه ایجاد شد. اکنون بخش‌ها را اضافه کنید.');
    }

    public function edit(Page $page)
    {
        $this->authorizePerm('content.manage');
        $page->load(['sections', 'revisions' => fn ($q) => $q->latest('id')->limit(20)]);
        $schemas = SectionSchema::all();

        return view('admin.pages.edit', compact('page', 'schemas') + [
            'title' => 'ویرایش صفحه: '.$page->title,
            'templates' => ['default' => 'پیش‌فرض (بلوکی)', 'landing' => 'صفحه فرود', 'legal' => 'حقوقی / متنی'],
        ]);
    }

    public function update(Request $request, Page $page)
    {
        $this->authorizePerm('content.manage');
        $data = $this->validated($request, $page);
        if (empty($data['slug'])) {
            $data['slug'] = $page->slug;
        }
        if (isset($data['content'])) {
            $data['content'] = app(HtmlSanitizer::class)->clean($data['content']);
        }
        if ($data['status'] === 'published' && empty($data['published_at']) && empty($page->published_at)) {
            $data['published_at'] = now();
        }
        $page->update($data);
        if ($page->slug === 'home') {
            \Illuminate\Support\Facades\Cache::forget('cms.page.home');
        }
        if ($request->boolean('save_revision')) {
            $this->snapshot($page->fresh('sections'), $request->input('revision_note', 'ذخیره دستی'));
        }
        AuditLogger::log('page.update', 'ویرایش صفحه '.$page->title, $page);

        return back()->with('success', 'صفحه به‌روزرسانی شد.');
    }

    public function destroy(Page $page)
    {
        $this->authorizePerm('content.manage');
        if ($page->is_system) {
            return back()->with('error', 'صفحه‌های سیستمی قابل حذف نیستند (فقط ویرایش).');
        }
        if ($page->slug === 'home') {
            return back()->with('error', 'صفحه اصلی قابل حذف نیست.');
        }
        $title = $page->title;
        $page->delete();
        AuditLogger::log('page.delete', 'حذف صفحه '.$title);

        return redirect()->route('admin.pages.index')->with('success', 'صفحه حذف شد.');
    }

    // ---- Sections ----
    public function addSection(Request $request, Page $page)
    {
        $this->authorizePerm('content.manage');
        $data = $request->validate(['type' => ['required', 'in:'.implode(',', array_keys(SectionSchema::all()))], 'name' => ['nullable', 'string', 'max:150']]);
        $section = $page->sections()->create([
            'type' => $data['type'],
            'name' => $data['name'] ?: (SectionSchema::get($data['type'])['label'] ?? $data['type']),
            'content' => SectionSchema::defaults($data['type']),
            'settings' => ['anchor' => '', 'spacing' => 'normal', 'surface' => 'default'],
            'sort_order' => (int) $page->sections()->max('sort_order') + 1,
            'is_visible' => true,
        ]);
        \Illuminate\Support\Facades\Cache::forget('cms.page.home');
        AuditLogger::log('page.section.add', 'افزودن بخش '.$section->name.' به صفحه '.$page->title, $page);

        return redirect()->route('admin.pages.edit', $page)->with('success', 'بخش اضافه شد.')->withFragment('section-'.$section->id);
    }

    public function updateSection(Request $request, Page $page, PageSection $section)
    {
        $this->authorizePerm('content.manage');
        abort_unless($section->page_id === $page->id, 404);
        $field = $request->input('content.'.$request->input('_field'));
        // Generic fields are saved all at once from the section card form.
        $content = SectionSchema::parse($section->type, $request, $section->content ?? []);
        $section->update([
            'name' => $request->filled('name') ? strip_tags((string) $request->input('name')) : $section->name,
            'content' => $content,
            'settings' => [
                'anchor' => preg_replace('/[^a-zA-Z0-9\-_]/', '', (string) $request->input('settings.anchor', '')),
                'spacing' => in_array($request->input('settings.spacing'), ['normal', 'compact', 'spacious'], true) ? $request->input('settings.spacing') : 'normal',
                'surface' => in_array($request->input('settings.surface'), ['default', 'alt'], true) ? $request->input('settings.surface') : 'default',
            ],
        ]);
        \Illuminate\Support\Facades\Cache::forget('cms.page.home');
        AuditLogger::log('page.section.update', 'ویرایش بخش '.$section->name.' صفحه '.$page->title, $section);

        return redirect()->route('admin.pages.edit', $page)->with('success', 'بخش ذخیره شد.')->withFragment('section-'.$section->id);
    }

    public function toggleSection(Page $page, PageSection $section)
    {
        $this->authorizePerm('content.manage');
        abort_unless($section->page_id === $page->id, 404);
        $section->update(['is_visible' => ! $section->is_visible]);
        \Illuminate\Support\Facades\Cache::forget('cms.page.home');
        AuditLogger::log('page.section.toggle', 'تغییر نمایش بخش '.$section->name, $section);

        return back()->with('success', 'نمایش بخش تغییر کرد.')->withFragment('section-'.$section->id);
    }

    public function reorderSection(Page $page, PageSection $section, string $direction)
    {
        $this->authorizePerm('content.manage');
        abort_unless($section->page_id === $page->id, 404);
        abort_unless(in_array($direction, ['up', 'down'], true), 404);
        $sections = $page->sections()->get()->values();
        $index = $sections->search(fn ($s) => $s->id === $section->id);
        $swapIndex = $direction === 'up' ? $index - 1 : $index + 1;
        if ($index === false || $swapIndex < 0 || $swapIndex >= $sections->count()) {
            return back()->with('error', 'امکان جابه‌جایی بیشتر در این جهت وجود ندارد.');
        }
        DB::transaction(function () use ($sections, $index, $swapIndex) {
            foreach ($sections as $i => $s) {
                $s->update(['sort_order' => $i + 1]);
            }
            $a = $sections[$index];
            $b = $sections[$swapIndex];
            $sections[$index]->update(['sort_order' => $b->sort_order]);
            $sections[$swapIndex]->update(['sort_order' => $a->sort_order]);
        });
        \Illuminate\Support\Facades\Cache::forget('cms.page.home');

        return back()->with('success', 'ترتیب بخش‌ها تغییر کرد.')->withFragment('section-'.$section->id);
    }

    public function deleteSection(Page $page, PageSection $section)
    {
        $this->authorizePerm('content.manage');
        abort_unless($section->page_id === $page->id, 404);
        $name = $section->name;
        $section->delete();
        \Illuminate\Support\Facades\Cache::forget('cms.page.home');
        AuditLogger::log('page.section.delete', 'حذف بخش '.$name.' از صفحه '.$page->title, $page);

        return redirect()->route('admin.pages.edit', $page)->with('success', 'بخش حذف شد.');
    }

    // ---- Revisions ----
    public function snapshot(Page $page, ?string $note = null): PageRevision
    {
        $page->load('sections');
        $snapshot = [
            'page' => $page->only(['title', 'slug', 'excerpt', 'content', 'template', 'status', 'published_at', 'meta_title', 'meta_description', 'og_image']),
            'sections' => $page->sections->map(fn ($s) => $s->only(['type', 'name', 'content', 'settings', 'sort_order', 'is_visible']))->toArray(),
        ];

        return PageRevision::create([
            'page_id' => $page->id,
            'user_id' => auth()->id(),
            'snapshot' => $snapshot,
            'note' => $note ? mb_substr($note, 0, 250) : null,
            'created_at' => now(),
        ]);
    }

    public function saveRevision(Request $request, Page $page)
    {
        $this->authorizePerm('content.manage');
        $this->snapshot($page->fresh('sections'), $request->input('note', 'نسخه دستی'));
        AuditLogger::log('page.revision', 'ثبت نسخه جدید برای صفحه '.$page->title, $page);

        return back()->with('success', 'نسخه جدید ثبت شد.');
    }

    public function restoreRevision(Page $page, PageRevision $revision)
    {
        $this->authorizePerm('content.manage');
        abort_unless($revision->page_id === $page->id, 404);
        $snapshot = $revision->snapshot;
        $this->snapshot($page->fresh('sections'), 'پیش از بازگردانی به نسخه #'.$revision->id);
        DB::transaction(function () use ($page, $snapshot) {
            $page->update($snapshot['page'] ?? []);
            $page->sections()->delete();
            foreach ($snapshot['sections'] ?? [] as $s) {
                $page->sections()->create([
                    'type' => $s['type'],
                    'name' => $s['name'] ?? null,
                    'content' => $s['content'] ?? [],
                    'settings' => $s['settings'] ?? [],
                    'sort_order' => $s['sort_order'] ?? 0,
                    'is_visible' => $s['is_visible'] ?? true,
                ]);
            }
        });
        \Illuminate\Support\Facades\Cache::forget('cms.page.home');
        AuditLogger::log('page.restore', 'بازگردانی صفحه '.$page->title.' به نسخه #'.$revision->id, $page);

        return redirect()->route('admin.pages.edit', $page)->with('success', 'صفحه به نسخه انتخاب‌شده بازگردانده شد.');
    }

    public function preview(Page $page)
    {
        $this->authorizePerm('content.manage');
        $page->load(['sections' => fn ($q) => $q->where('is_visible', true)]);

        return response()->view('pages.preview', [
            'page' => $page,
            'title' => 'پیش‌نمایش: '.$page->title,
        ]);
    }

    private function authorizePerm(string $permission): void
    {
        abort_unless(auth()->user()->hasPermission($permission), 403);
    }

    private function validated(Request $request, ?Page $page = null): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:191', 'regex:/^[a-zA-Z0-9\-\/_]+$/', 'unique:pages,slug'.($page ? ','.$page->id : '')],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'content' => ['nullable', 'string'],
            'template' => ['required', 'in:default,landing,legal'],
            'status' => ['required', 'in:draft,published,scheduled'],
            'published_at' => ['nullable', 'date'],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:500'],
            'og_image' => ['nullable', 'string', 'max:500'],
            'show_in_sitemap' => ['nullable', 'boolean'],
        ], [], ['title' => 'عنوان', 'slug' => 'نامک', 'status' => 'وضعیت']) + ['show_in_sitemap' => (int) $request->boolean('show_in_sitemap')];
    }

    private function uniqueSlug(string $title): string
    {
        $slug = Str::slug($title);
        if ($slug === '') {
            $slug = 'page-'.Str::lower(Str::random(6));
        }
        $base = $slug;
        $i = 2;
        while (Page::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}
