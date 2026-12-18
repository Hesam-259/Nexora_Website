<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ServiceRequest;
use App\Models\ServiceRequestEvent;
use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class ServiceRequestController extends Controller
{
    public function create()
    {
        $products = Product::published()->orderBy('name')->get(['id', 'name', 'type']);
        $orgTypes = config('nexora.organization_types');
        $serviceCity = config('nexora.service_city');

        return view('service-requests.create', compact('products', 'orgTypes', 'serviceCity') + [
            'title' => 'درخواست خدمات حضوری در یزد',
            'metaDescription' => 'درخواست نصب، راه‌اندازی و پشتیبانی حضوری محصولات Nexora در یزد',
        ]);
    }

    public function store(Request $request)
    {
        if ($request->filled('website')) {
            return redirect()->route('service-requests.create')->with('success', 'درخواست شما ثبت شد.');
        }

        $data = $request->validate([
            'product_id' => ['nullable', 'exists:products,id'],
            'organization_type' => ['required', 'in:'.implode(',', array_keys(config('nexora.organization_types')))],
            'organization_name' => ['nullable', 'string', 'max:190'],
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:190'],
            'city' => ['required', 'string', 'max:100'],
            'user_count' => ['nullable', 'integer', 'min:1', 'max:1000000'],
            'services' => ['required', 'array', 'min:1'],
            'services.*' => ['string', 'in:installation,configuration,training,consultation,ai_setup,support'],
            'current_setup' => ['nullable', 'string', 'max:2000'],
            'preferred_contact' => ['required', 'in:phone,email,sms'],
            'description' => ['nullable', 'string', 'max:5000'],
        ], [], [
            'organization_type' => 'نوع سازمان', 'name' => 'نام', 'phone' => 'شماره تماس', 'city' => 'شهر',
            'services' => 'خدمات مورد نیاز', 'preferred_contact' => 'روش ارتباط',
        ]);

        do {
            $code = 'SR-'.now()->format('ymd').'-'.strtoupper(Str::random(16));
        } while (ServiceRequest::where('tracking_code', $code)->exists());

        $data['tracking_code'] = $code;
        $data['user_id'] = Auth::id();
        $data['status'] = 'new';
        $serviceRequest = ServiceRequest::create($data);
        ServiceRequestEvent::create([
            'service_request_id' => $serviceRequest->id,
            'user_id' => Auth::id(),
            'status' => 'new',
            'note' => 'درخواست توسط مشتری ثبت شد.',
            'created_at' => now(),
        ]);

        User::whereHas('roles', fn ($q) => $q->whereIn('name', ['super_admin', 'administrator', 'support_agent', 'sales_manager']))->get()
            ->each(fn ($u) => UserNotification::send($u->id, 'درخواست خدمات حضوری جدید: '.$serviceRequest->name, $serviceRequest->city, route('admin.service-requests.show', $serviceRequest->id), 'service'));

        return redirect()->route('service-requests.thanks', $serviceRequest->tracking_code);
    }

    public function thanks(string $code)
    {
        $serviceRequest = ServiceRequest::where('tracking_code', $code)->firstOrFail();

        return view('service-requests.thanks', [
            'serviceRequest' => $serviceRequest,
            'title' => 'درخواست خدمات ثبت شد',
        ]);
    }
}
