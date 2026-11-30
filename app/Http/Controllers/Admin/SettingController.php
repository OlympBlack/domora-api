<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AppSetting;
use App\Services\PlatformService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(AppSetting::orderBy('key')->get());
    }

    public function update(Request $request, PlatformService $platform): JsonResponse
    {
        $validated = $request->validate([
            'settings' => ['required', 'array'],
            'settings.*.key' => ['required', 'string', 'max:120'],
            'settings.*.value' => ['required', 'string', 'max:500'],
        ]);

        foreach ($validated['settings'] as $setting) {
            AppSetting::updateOrCreate(['key' => $setting['key']], ['value' => $setting['value']]);
        }

        $platform->audit($request->user(), 'settings.updated', AppSetting::class, null, ['count' => count($validated['settings'])]);

        return response()->json(AppSetting::orderBy('key')->get());
    }
}
