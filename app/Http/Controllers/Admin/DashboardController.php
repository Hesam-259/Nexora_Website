<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\License;
use App\Models\Order;
use App\Models\Product;
use App\Models\ServiceRequest;
use App\Models\Subscription;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $from = $request->filled('from') ? Carbon::parse($request->from)->startOfDay() : now()->subDays(30)->startOfDay();
        $to = $request->filled('to') ? Carbon::parse($request->to)->endOfDay() : now()->endOfDay();
        if ($from->gt($to)) {
            [$from, $to] = [$to->copy()->startOfDay(), $from->copy()->endOfDay()];
        }

        $paidOrders = Order::where('payment_status', 'paid')->whereBetween('paid_at', [$from, $to]);
        $revenue = (int) (clone $paidOrders)->sum('total');

        $stats = [
            'revenue' => $revenue,
            'paid_orders_count' => (clone $paidOrders)->count(),
            'orders_count' => Order::whereBetween('created_at', [$from, $to])->count(),
            'pending_orders' => Order::whereIn('status', ['pending_confirmation', 'pending_payment'])->count(),
            'new_users' => User::whereBetween('created_at', [$from, $to])->count(),
            'total_users' => User::count(),
            'products_count' => Product::count(),
            'published_products' => Product::published()->count(),
            'active_licenses' => License::where('status', 'active')->count(),
            'active_subscriptions' => Subscription::where('status', 'active')->count(),
            'open_tickets' => Ticket::whereNotIn('status', ['closed', 'resolved'])->count(),
            'new_services' => ServiceRequest::where('status', 'new')->count(),
        ];

        $lowStock = Product::where('track_stock', true)->whereNotNull('stock_quantity')
            ->whereColumn('stock_quantity', '<=', 'low_stock_threshold')->orderBy('stock_quantity')->limit(5)->get();

        $recentOrders = Order::with('user')->latest()->limit(6)->get();
        $recentTickets = Ticket::with('user')->latest()->limit(5)->get();
        $recentUsers = User::latest()->limit(5)->get();
        $recentAudit = AuditLog::with('user')->latest('id')->limit(8)->get();

        // Revenue for the last 6 months (computed in PHP for DB portability).
        $monthly = [];
        for ($i = 5; $i >= 0; $i--) {
            $m = now()->subMonths($i)->startOfMonth();
            $monthly[$m->format('Y-m')] = ['label' => \App\Support\Jalali::monthName((int) \App\Support\Jalali::toJalali((int) $m->format('Y'), (int) $m->format('n'), 1)[1]), 'total' => 0];
        }
        $paidForChart = Order::where('payment_status', 'paid')->whereNotNull('paid_at')->where('paid_at', '>=', now()->subMonths(5)->startOfMonth())->get(['total', 'paid_at']);
        foreach ($paidForChart as $o) {
            $key = $o->paid_at->format('Y-m');
            if (isset($monthly[$key])) {
                $monthly[$key]['total'] += (int) $o->total;
            }
        }
        $maxMonth = max(1, collect($monthly)->max('total'));

        return view('admin.dashboard', [
            'title' => 'داشبورد مدیریت',
            'stats' => $stats,
            'lowStock' => $lowStock,
            'recentOrders' => $recentOrders,
            'recentTickets' => $recentTickets,
            'recentUsers' => $recentUsers,
            'recentAudit' => $recentAudit,
            'monthly' => $monthly,
            'maxMonth' => $maxMonth,
            'from' => $from,
            'to' => $to,
        ]);
    }
}
