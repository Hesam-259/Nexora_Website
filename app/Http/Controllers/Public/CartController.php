<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\CartService;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function __construct(private CartService $cart) {}

    public function index()
    {
        $summary = $this->cart->summary();

        return view('cart.index', $summary + [
            'title' => 'سبد خرید',
            'metaDescription' => 'سبد خرید Nexora',
        ]);
    }

    public function add(Request $request, Product $product)
    {
        $data = $request->validate([
            'plan_id' => ['nullable', 'integer'],
            'variant_id' => ['nullable', 'integer'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);
        $result = $this->cart->add($product, $data['plan_id'] ?? null, $data['variant_id'] ?? null, (int) ($data['quantity'] ?? 1));

        if ($request->expectsJson()) {
            return response()->json($result + ['count' => $this->cart->current()->count]);
        }

        return $result['ok'] ? back()->with('success', $result['message']) : back()->with('error', $result['message']);
    }

    public function update(Request $request, int $item)
    {
        $data = $request->validate(['quantity' => ['required', 'integer', 'min:0', 'max:100']]);
        $this->assertOwnItem($item);
        $result = $this->cart->updateQuantity($item, (int) $data['quantity']);

        return back()->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    public function remove(int $item)
    {
        $this->assertOwnItem($item);
        $this->cart->remove($item);

        return back()->with('success', 'محصول از سبد خرید حذف شد.');
    }

    public function applyDiscount(Request $request)
    {
        $data = $request->validate(['code' => ['required', 'string', 'max:60']]);
        $result = $this->cart->applyDiscount($data['code']);

        return back()->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    public function removeDiscount()
    {
        $this->cart->removeDiscount();

        return back()->with('success', 'کد تخفیف حذف شد.');
    }

    private function assertOwnItem(int $itemId): void
    {
        $cart = $this->cart->current();
        abort_unless($cart->items()->whereKey($itemId)->exists(), 404);
    }
}
