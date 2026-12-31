<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVersion;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class DownloadController extends Controller
{
    private const DIGITAL_TYPES = ['software', 'digital', 'hybrid', 'bundle'];

    public function index()
    {
        $user = Auth::user();

        // Candidate products: free products, products with any license, and paid order items
        // with download access. Each candidate is then checked with canDownload() so the
        // listing and the download endpoint always enforce the same entitlement rules.
        $candidateIds = Product::published()->where('price_type', 'free')->pluck('id')
            ->merge($user->licenses()->pluck('product_id'))
            ->merge(OrderItem::whereHas('order', fn ($q) => $q->where('user_id', $user->id)
                ->whereIn('payment_status', ['paid', 'partially_refunded']))
                ->where('download_access', true)->whereNotNull('product_id')->pluck('product_id'))
            ->unique();

        $products = Product::whereIn('id', $candidateIds)
            ->where('status', 'published')->where('is_active', true)
            ->where(fn ($q) => $q->whereNull('published_at')->orWhere('published_at', '<=', now()))
            ->with(['versions' => fn ($q) => $q->where('is_deprecated', false)->whereNotNull('file_path')
                ->orderByDesc('is_latest')->orderByDesc('released_at')->orderByDesc('id'), 'images'])
            ->orderBy('name')->get()
            ->filter(fn (Product $product) => $this->canDownload($user, $product) && $product->versions->isNotEmpty())
            ->values();

        $licenses = $user->licenses()->where('status', 'active')->get()->keyBy('product_id');

        return view('customer.downloads', compact('products', 'licenses') + ['title' => 'مرکز دانلود']);
    }

    public function download(ProductVersion $version)
    {
        $user = Auth::user();
        $product = $version->product;
        abort_unless($product && $product->status === 'published' && $product->is_active, 404);
        abort_if($version->is_deprecated, 404, 'این نسخه بازنشسته شده است.');
        abort_unless($version->has_file, 404, 'فایلی برای این نسخه بارگذاری نشده است.');

        if (! $this->canDownload($user, $product)) {
            abort(403, 'برای دانلود این محصول باید لایسنس فعال داشته باشید.');
        }

        $path = (string) $version->file_path;
        abort_if($path === '' || str_contains($path, '..') || str_starts_with($path, '/') || str_contains($path, "\0"), 404);

        $disk = Storage::disk(config('nexora.releases.disk', 'local'));
        if (! $disk->exists($path)) {
            abort(404, 'فایل نسخه انتخاب‌شده در سرور موجود نیست.');
        }

        $filename = $version->file_name ?: ($product->slug.'-'.$version->version.'.zip');
        $filename = basename(str_replace('\\', '/', $filename));
        $filename = trim(preg_replace('/[\r\n"\/\\\\]+/', '_', $filename));
        if ($filename === '' || $filename === '.') {
            $filename = 'download-'.$version->id.'.zip';
        }

        $version->increment('downloads_count');

        return $disk->download($path, $filename);
    }

    /** Single entitlement rule shared by the download center and the download endpoint. */
    private function canDownload(User $user, Product $product): bool
    {
        if ($product->status !== 'published' || ! $product->is_active || $product->trashed()) {
            return false;
        }
        if ($product->published_at && $product->published_at->isFuture()) {
            return false;
        }
        if ($product->price_type === 'free') {
            return true;
        }
        if (! in_array($product->type, self::DIGITAL_TYPES, true)) {
            return false;
        }

        $licenses = $user->licenses()->where('product_id', $product->id);
        $hasValid = (clone $licenses)->where('status', 'active')
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->exists();
        if ($hasValid) {
            return true;
        }
        // If this customer has a license for the product but none is active/valid (revoked,
        // expired or suspended), a stale order-item flag must not bypass that restriction.
        if ((clone $licenses)->exists()) {
            return false;
        }

        return OrderItem::where('product_id', $product->id)
            ->where('download_access', true)
            ->whereHas('order', fn ($q) => $q->where('user_id', $user->id)
                ->whereIn('payment_status', ['paid', 'partially_refunded']))
            ->exists();
    }
}
