<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\License;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Refund;
use App\Models\ServiceRequest;
use App\Models\Subscription;
use App\Models\Ticket;
use App\Models\User;
use App\Support\Jalali;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * Dashboard financial definitions (all amounts are integer Toman):
 * - Gross paid revenue: order total of orders with a verified payment (paid_at in range) whose
 *   payment_status is paid, partially_refunded or refunded.
 * - Completed refunds: sum of completed refunds whose confirmed_at is in range (includes
 *   duplicate-charge refunds recorded against a payment).
 * - Net revenue: gross paid revenue minus completed refunds. Refunds for orders paid in an
 *   earlier period are shown in the period they were confirmed, so net can be negative.
 * - Duplicate successful payments: current count of additional successful charges awaiting
 *   manual investigation (payment status duplicate_charge).
 */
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

        $paidStatuses = ['paid', 'partially_refunded', 'refunded'];
        $paidOrders = $canOrders ? Order::whereIn('payment_status', $paidStatuses)->whereBetween('paid_at', [$from, $to]) : null;
        $grossRevenue = $paidOrders ? (int) (clone $paidOrders)->sum('total') : 0;
        $completedRefunds = $canOrders ? (int) Refund::where('status', 'completed')->whereBetween('confirmed_at', [$from, $to])->sum('amount') : 0;
        $netRevenue = $grossRevenue - $completedRefunds;

        $stats = [
            'gross_revenue' => $grossRevenue,
            'refunds_total' => $completedRefunds,
            'net_revenue' => $netRevenue,
            'revenue' => $netRevenue,
            'paid_orders_count' => $paidOrders ? (clone $paidOrders)->count() : 0,
            'partial_refund_orders' => $canOrders ? Order::where('payment_status', 'partially_refunded')->whereBetween('paid_at', [$from, $to])->count() : 0,
            'full_refund_orders' => $canOrders ? Order::where('payment_status', 'refunded')->whereBetween('paid_at', [$from, $to])->count() : 0,
            'pending_payments' => $canOrders ? Payment::where('status', 'pending')->whereBetween('created_at', [$from, $to])->count() : 0,
            'failed_payments' => $canOrders ? Payment::where('status', 'failed')->whereBetween('updated_at', [$from, $to])->count() : 0,
            'duplicate_payments' => $canOrders ? Payment::where('status', 'duplicate_charge')->count() : 0,
            'manual_review_payments' => $canOrders ? Payment::whereIn('status', ['manual_review', 'verified_pending_settlement'])->count() : 0,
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

        // Net revenue for the last 6 months: gross paid in month minus completed refunds in month.
        $monthly = [];
        for ($i = 5; $i >= 0; $i--) {
            $m = now()->subMonths($i)->startOfMonth();
            $monthly[$m->format('Y-m')] = [
                'label' => Jalali::monthName((int) Jalali::toJalali((int) $m->format('Y'), (int) $m->format('n'), 1)[1]),
                'gross' => 0,
                'refunds' => 0,
                'total' => 0,
            ];
        }
        if ($canOrders) {
            $chartStart = now()->subMonths(5)->startOfMonth();
            $paidForChart = Order::whereIn('payment_status', $paidStatuses)
                ->whereNotNull('paid_at')->where('paid_at', '>=', $chartStart)
                ->get(['total', 'paid_at']);
            foreach ($paidForChart as $o) {
                $key = $o->paid_at->format('Y-m');
                if (isset($monthly[$key])) {
                    $monthly[$key]['gross'] += (int) $o->total;
                }
            }
            $refundsForChart = Refund::where('status', 'completed')
                ->whereNotNull('confirmed_at')->where('confirmed_at', '>=', $chartStart)
                ->get(['amount', 'confirmed_at']);
            foreach ($refundsForChart as $r) {
                $key = $r->confirmed_at->format('Y-m');
                if (isset($monthly[$key])) {
                    $monthly[$key]['refunds'] += (int) $r->amount;
                }
            }
            foreach ($monthly as $key => $row) {
                $monthly[$key]['total'] = $row['gross'] - $row['refunds'];
            }
        }
        $maxMonth = max(1, collect($monthly)->max(fn ($row) => max(0, $row['total'])));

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
