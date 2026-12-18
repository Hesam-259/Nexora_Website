<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Feedback;
use App\Models\ServiceRequest;
use Illuminate\Http\Request;

class TrackController extends Controller
{
    public function index()
    {
        return view('track.index', [
            'title' => 'پیگیری درخواست',
            'metaDescription' => 'پیگیری وضعیت بازخورد یا درخواست خدمات حضوری با کد رهگیری',
            'result' => null,
            'code' => '',
        ]);
    }

    public function lookup(Request $request)
    {
        $request->validate(['code' => ['required', 'string', 'max:40']], [], ['code' => 'کد رهگیری']);
        $code = strtoupper(trim(en_num($request->code)));
        $result = null;
        if ($feedback = Feedback::where('tracking_code', $code)->first()) {
            $result = ['type' => 'feedback', 'model' => $feedback];
        } elseif ($serviceRequest = ServiceRequest::where('tracking_code', $code)->first()) {
            $result = ['type' => 'service', 'model' => $serviceRequest];
        }

        return view('track.index', [
            'title' => 'پیگیری درخواست',
            'metaDescription' => 'پیگیری وضعیت بازخورد یا درخواست خدمات حضوری',
            'result' => $result,
            'code' => $code,
        ])->with('notFound', ! $result);
    }
}
