<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Invoice;
use Illuminate\Http\Request;

class InvoiceController extends Controller
{
    public function index(Request $request)
    {
        abort_unless(auth()->user()->hasPermission('orders.view'), 403);
        $query = Invoice::with(['order', 'user']);
        if ($q = trim((string) $request->get('q'))) {
            $query->where(fn ($s) => $s->where('invoice_number', 'like', "%{$q}%")->orWhereHas('user', fn ($u) => $u->where('name', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%")));
        }
        if ($status = $request->get('status')) {
            $query->where('status', $status);
        }
        $invoices = $query->latest()->paginate(15)->withQueryString();

        return view('admin.invoices.index', compact('invoices') + ['title' => 'فاکتورها']);
    }
}
