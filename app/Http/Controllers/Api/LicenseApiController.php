<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\LicenseService;
use Illuminate\Http\Request;

class LicenseApiController extends Controller
{
    public function __construct(private LicenseService $licenses) {}

    public function validateKey(Request $request)
    {
        $data = $request->validate([
            'license_key' => ['required', 'string', 'max:100'],
            'product' => ['nullable', 'string', 'max:191'],
        ]);

        return response()->json($this->licenses->validate($data['license_key'], $data['product'] ?? null));
    }

    public function activate(Request $request)
    {
        $data = $request->validate([
            'license_key' => ['required', 'string', 'max:100'],
            'product' => ['nullable', 'string', 'max:191'],
            'device_id' => ['required', 'string', 'max:191'],
            'device_name' => ['nullable', 'string', 'max:191'],
            'os' => ['nullable', 'string', 'max:100'],
        ]);

        $result = $this->licenses->activate($data['license_key'], $data['device_id'], $data['device_name'] ?? null, $data['os'] ?? null, $request->ip());

        return response()->json($result, $result['valid'] ? 200 : 422);
    }

    public function deactivate(Request $request)
    {
        $data = $request->validate([
            'license_key' => ['required', 'string', 'max:100'],
            'device_id' => ['required', 'string', 'max:191'],
        ]);
        $result = $this->licenses->deactivate($data['license_key'], $data['device_id']);

        return response()->json($result, $result['valid'] ? 200 : 422);
    }

    public function latestVersion(Request $request, string $slug)
    {
        $data = $request->validate(['license_key' => ['required', 'string', 'max:100']]);
        $product = Product::published()->where('slug', $slug)->first();
        if (! $product) {
            return response()->json(['ok' => false, 'message' => 'Product not found.'], 404);
        }
        $check = $this->licenses->validate($data['license_key'], $slug);
        if (! $check['valid']) {
            return response()->json(['ok' => false, 'message' => $check['message'] ?? 'Invalid license.'], 403);
        }
        $version = $product->versions()->where('is_deprecated', false)->orderByDesc('is_latest')->orderByDesc('released_at')->first();
        if (! $version) {
            return response()->json(['ok' => false, 'message' => 'No release is available.'], 404);
        }

        return response()->json([
            'ok' => true,
            'product' => $product->slug,
            'version' => $version->version,
            'channel' => $version->channel,
            'released_at' => $version->released_at?->toIso8601String(),
            'release_notes' => $version->release_notes,
            'system_requirements' => $version->system_requirements,
            'file_size' => $version->file_size,
            'checksum_sha256' => $version->checksum_sha256,
        ]);
    }
}
