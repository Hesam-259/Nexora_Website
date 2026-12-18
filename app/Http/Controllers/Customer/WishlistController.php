<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Wishlist;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class WishlistController extends Controller
{
    public function index()
    {
        $items = Auth::user()->wishlist()->with('product.images')->latest()->paginate(12);

        return view('customer.wishlist', compact('items') + ['title' => 'علاقه‌مندی‌ها']);
    }

    public function toggle(Request $request, Product $product)
    {
        $existing = Wishlist::where('user_id', Auth::id())->where('product_id', $product->id)->first();
        if ($existing) {
            $existing->delete();
            $message = 'از علاقه‌مندی‌ها حذف شد.';
        } else {
            Wishlist::create(['user_id' => Auth::id(), 'product_id' => $product->id]);
            $message = 'به علاقه‌مندی‌ها اضافه شد.';
        }

        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'in_wishlist' => ! $existing, 'message' => $message]);
        }

        return back()->with('success', $message);
    }

    public function serviceRequests()
    {
        $requests = Auth::user()->serviceRequests()->with('product')->latest()->paginate(10);

        return view('customer.service-requests', compact('requests') + ['title' => 'درخواست‌های خدمات حضوری']);
    }
}
