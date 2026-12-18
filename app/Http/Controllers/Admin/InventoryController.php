<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\InventoryMovement;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InventoryController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(auth()->user()->hasPermission('inventory.manage'), 403);
        $query = Product::whereIn('type', ['hardware', 'hybrid', 'bundle'])->orWhere('track_stock', true)->with('variants');
        if ($q = trim((string) $request->get('q'))) {
            $query->where('name', 'like', "%{$q}%");
        }
        $products = $query->orderBy('name')->paginate(15)->withQueryString();
        $movements = InventoryMovement::with(['product', 'user'])->latest()->limit(15)->get();

        return view('admin.inventory.index', compact('products', 'movements') + ['title' => 'انبار و موجودی']);
    }

    public function adjust(Request $request, Product $product)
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

        DB::transaction(function () use ($product, $variant, $data) {
            if ($variant) {
                $delta = $data['type'] === 'in' ? $data['quantity'] : ($data['type'] === 'out' ? -$data['quantity'] : $data['quantity'] - $variant->stock_quantity);
                $variant->update(['stock_quantity' => $data['type'] === 'adjustment' ? $data['quantity'] : max(0, $variant->stock_quantity + $delta)]);
                $deltaForLog = $data['type'] === 'adjustment' ? $data['quantity'] - ((int) $variant->getOriginal('stock_quantity')) : $delta;
            } else {
                $current = (int) ($product->stock_quantity ?? 0);
                $new = $data['type'] === 'in' ? $current + $data['quantity'] : ($data['type'] === 'out' ? max(0, $current - $data['quantity']) : $data['quantity']);
                $deltaForLog = $new - $current;
                $product->update(['stock_quantity' => $new, 'track_stock' => true]);
            }
            InventoryMovement::create([
                'product_id' => $product->id,
                'variant_id' => $variant?->id,
                'type' => $data['type'],
                'quantity' => $data['type'] === 'out' ? -abs($deltaForLog) : $deltaForLog,
                'reason' => $data['reason'],
                'user_id' => auth()->id(),
            ]);
        });
        AuditLogger::log('inventory.adjust', "تعدیل موجودی {$product->name} ({$data['type']} {$data['quantity']})", $product);

        return back()->with('success', 'موجودی به‌روزرسانی شد.');
    }
}
