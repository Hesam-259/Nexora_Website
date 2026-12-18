<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index()
    {
        $user = Auth::user();
        $user->load(['roles']);

        $data = [
            'ordersCount' => $user->orders()->count(),
            'pendingOrders' => $user->orders()->whereNotIn('status', ['completed', 'cancelled'])->count(),
            'licensesCount' => $user->licenses()->where('status', 'active')->count(),
            'ticketsCount' => $user->tickets()->whereNotIn('status', ['closed', 'resolved'])->count(),
            'subscriptionsCount' => $user->subscriptions()->where('status', 'active')->count(),
            'recentOrders' => $user->orders()->latest()->limit(5)->get(),
            'recentNotifications' => $user->userNotifications()->latest()->limit(5)->get(),
            'activeLicenses' => $user->licenses()->with('product')->where('status', 'active')->latest()->limit(4)->get(),
        ];

        return view('customer.dashboard', $data + ['title' => 'داشبورد من']);
    }

    public function notifications()
    {
        $notifications = Auth::user()->userNotifications()->latest()->paginate(15);

        return view('customer.notifications', compact('notifications') + ['title' => 'اعلان‌ها']);
    }

    public function readNotification(int $id)
    {
        $notification = Auth::user()->userNotifications()->findOrFail($id);
        $notification->update(['is_read' => true, 'read_at' => now()]);

        return $notification->url ? redirect($notification->url) : back();
    }

    public function readAllNotifications()
    {
        Auth::user()->userNotifications()->where('is_read', false)->update(['is_read' => true, 'read_at' => now()]);

        return back()->with('success', 'همه اعلان‌ها خوانده شدند.');
    }
}
