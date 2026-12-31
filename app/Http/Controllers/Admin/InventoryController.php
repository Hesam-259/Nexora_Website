<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\AuditLogger;
use App\Services\InventoryService;
use Illuminate\Http\Request;

class InventoryController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(auth()->user()->hasPermission('inventory.manage'), 403);
        $query = Product::where(function ($sub) {
            $sub->whereIn('type', ['hardware', 'hybrid', 'bundle'])->orWhere('track_stock', true);
        })->with('variants');
        if ($q = trim((string) $request->get('q'))) {
            $query->where('name', 'like', "%{$q}%");
        }
        $products = $query->orderBy('name')->paginate(15)->withQueryString();
        $movements = InventoryMovement::with(['product', 'user'])->latest()->limit(15)->get();

        return view('admin.inventory.index', compact('products', 'movements') + ['title' => 'انبار و موجودی']);
    }

    public function adjust(Request $request, Product $product, InventoryService $inventory)
    {
        abort_unless(auth()->user()->hasPermission('inventory.manage'), 403);
        $data = $request->validate([
            'variant_id' => ['nullable', 'integer'],
            'type' => ['required', 'in:in,out,adjustment'],
            'quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'reason' => ['required', 'string', 'max:255'],
        ], [], ['type' => 'نوع تراکنش', 'quantity' => 'تعداد', 'reason' => 'دلیل']);

        $variant = null;
        if (! empty($data['variant_id'])) {
            $variant = ProductVariant::where('product_id', $product->id)->findOrFail($data['variant_id']);
        }

        try {
            $inventory->adjust($product, $variant, $data['type'], (int) $data['quantity'], $data['reason'], auth()->id());
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
        AuditLogger::log('inventory.adjust', "تعدیل موجودی {$product->name}".($variant ? " ({$variant->name})" : '')." — {$data['type']} {$data['quantity']}", $product);

        return back()->with('success', 'موجودی به‌روزرسانی شد.');
    }
}
