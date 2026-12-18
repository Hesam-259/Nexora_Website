<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVersion;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class DownloadController extends Controller
{
    public function index()
    {
        $user = Auth::user();

        // Products the customer can access: paid/free orders with download access, or active licenses, or free products.
        $ownedProductIds = $user->licenses()->where('status', 'active')->pluck('product_id')->unique();
        $orderProductIds = OrderItem::whereHas('order', fn ($q) => $q->where('user_id', $user->id)->where('payment_status', 'paid'))
            ->where('download_access', true)->whereNotNull('product_id')->pluck('product_id')->unique();
        $freeIds = Product::published()->where('price_type', 'free')->pluck('id');

        $productIds = $ownedProductIds->merge($orderProductIds)->merge($freeIds)->unique();
        $products = Product::whereIn('id', $productIds)->with(['versions' => fn ($q) => $q->where('is_deprecated', false), 'images'])->orderBy('name')->get();
        $licenses = $user->licenses()->where('status', 'active')->get()->keyBy('product_id');

        return view('customer.downloads', compact('products', 'licenses') + ['title' => 'مرکز دانلود']);
    }

    public function download(ProductVersion $version)
    {
        $user = Auth::user();
        $product = $version->product;
        abort_unless($product && $product->status === 'published', 404);
        abort_unless($version->has_file, 404, 'فایلی برای این نسخه بارگذاری نشده است.');

        $allowed = false;
        if ($product->price_type === 'free') {
            $allowed = true;
        } else {
            $license = $user->licenses()->where('product_id', $product->id)->where('status', 'active')->first();
            if ($license && $license->isValid()) {
                $allowed = true;
            }
        }
        if (! $allowed) {
            abort(403, 'برای دانلود این محصول باید لایسنس فعال داشته باشید.');
        }

        $disk = Storage::disk(config('nexora.releases.disk', 'local'));
        if (! $disk->exists($version->file_path)) {
            abort(404, 'فایل نسخه انتخاب‌شده در سرور موجود نیست.');
        }
        $version->increment('downloads_count');
        $filename = $version->file_name ?: ($product->slug.'-'.$version->version.'.zip');

        return $disk->download($version->file_path, $filename);
    }
}
