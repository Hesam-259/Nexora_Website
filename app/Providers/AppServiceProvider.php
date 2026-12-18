<?php

namespace App\Providers;

use App\Models\Banner;
use App\Models\License;
use App\Models\Menu;
use App\Models\Order;
use App\Models\ServiceRequest;
use App\Models\Ticket;
use App\Policies\LicensePolicy;
use App\Policies\OrderPolicy;
use App\Policies\ServiceRequestPolicy;
use App\Policies\TicketPolicy;
use App\Services\CartService;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Paginator::defaultView('components.pagination');

        Gate::policy(Order::class, OrderPolicy::class);
        Gate::policy(Ticket::class, TicketPolicy::class);
        Gate::policy(License::class, LicensePolicy::class);
        Gate::policy(ServiceRequest::class, ServiceRequestPolicy::class);

        View::composer('layouts.*', function ($view) {
            $data = [
                'headerMenu' => collect(),
                'footerMenus' => collect(),
                'announcement' => null,
                'cartCount' => 0,
                'unreadNotifications' => 0,
            ];
            try {
                if (Schema::hasTable('menus')) {
                    $menus = Menu::with(['roots' => fn ($q) => $q->where('is_visible', true)->with(['children' => fn ($c) => $c->where('is_visible', true)])])
                        ->whereIn('location', ['header', 'footer_1', 'footer_2'])->get()->keyBy('location');
                    $data['headerMenu'] = $menus->get('header')?->roots ?? collect();
                    $data['footerMenus'] = $menus->only(['footer_1', 'footer_2']);
                    $data['announcement'] = Banner::active('announcement')->first();
                }
                if (Schema::hasTable('carts')) {
                    $data['cartCount'] = app(CartService::class)->current()->count;
                }
                if (Auth::check() && Schema::hasTable('user_notifications')) {
                    $data['unreadNotifications'] = Auth::user()->userNotifications()->where('is_read', false)->count();
                }
            } catch (\Throwable $e) {
                // Database not migrated yet (e.g. during installation).
            }
            $view->with($data);
        });
    }
}
