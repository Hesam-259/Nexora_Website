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
use App\Support\Jalali;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $canOrders = $user->hasPermission('orders.view');
        $canProducts = $user->hasPermission('products.view');
        $canUsers = $user->hasPermission('users.view');
        $canLicenses = $user->hasPermission('licenses.manage');
        $canSubscriptions = $user->hasPermission('subscriptions.manage');
        $canTickets = $user->hasPermission('tickets.view');
        $canServices = $user->hasPermission('services.view');
        $canAudit = $user->hasPermission('audit.view');

        $from = $request->filled('from') ? Carbon::parse($request->from)->startOfDay() : now()->subDays(30)->startOfDay();
        $to = $request->filled('to') ? Carbon::parse($request->to)->endOfDay() : now()->endOfDay();
        if ($from->gt($to)) {
            [$from, $to] = [$to->copy()->startOfDay(), $from->copy()->endOfDay()];
        }

        $paidOrders = $canOrders ? Order::where('payment_status', 'paid')->whereBetween('paid_at', [$from, $to]) : null;
        $revenue = $paidOrders ? (int) (clone $paidOrders)->sum('total') : 0;

        $stats = [
            'revenue' => $revenue,
            'paid_orders_count' => $paidOrders ? (clone $paidOrders)->count() : 0,
            'orders_count' => $canOrders ? Order::whereBetween('created_at', [$from, $to])->count() : 0,
            'pending_orders' => $canOrders ? Order::whereIn('status', ['pending_confirmation', 'pending_payment'])->count() : 0,
            'new_users' => $canUsers ? User::whereBetween('created_at', [$from, $to])->count() : 0,
            'total_users' => $canUsers ? User::count() : 0,
            'products_count' => $canProducts ? Product::count() : 0,
            'published_products' => $canProducts ? Product::published()->count() : 0,
            'active_licenses' => $canLicenses ? License::where('status', 'active')->count() : 0,
            'active_subscriptions' => $canSubscriptions ? Subscription::where('status', 'active')->count() : 0,
            'open_tickets' => $canTickets ? Ticket::whereNotIn('status', ['closed', 'resolved'])->count() : 0,
            'new_services' => $canServices ? ServiceRequest::where('status', 'new')->count() : 0,
        ];

        $lowStock = $canProducts ? Product::where('track_stock', true)->whereNotNull('stock_quantity')
            ->whereColumn('stock_quantity', '<=', 'low_stock_threshold')->orderBy('stock_quantity')->limit(5)->get() : collect();

        $recentOrders = $canOrders ? Order::with('user')->latest()->limit(6)->get() : collect();
        $recentTickets = $canTickets ? Ticket::with('user')->latest()->limit(5)->get() : collect();
        $recentUsers = $canUsers ? User::latest()->limit(5)->get() : collect();
        $recentAudit = $canAudit ? AuditLog::with('user')->latest('id')->limit(8)->get() : collect();

        // Revenue for the last 6 months (computed in PHP for DB portability).
        $monthly = [];
        for ($i = 5; $i >= 0; $i--) {
            $m = now()->subMonths($i)->startOfMonth();
            $monthly[$m->format('Y-m')] = ['label' => Jalali::monthName((int) Jalali::toJalali((int) $m->format('Y'), (int) $m->format('n'), 1)[1]), 'total' => 0];
        }
        $paidForChart = $canOrders ? Order::where('payment_status', 'paid')->whereNotNull('paid_at')->where('paid_at', '>=', now()->subMonths(5)->startOfMonth())->get(['total', 'paid_at']) : collect();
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
