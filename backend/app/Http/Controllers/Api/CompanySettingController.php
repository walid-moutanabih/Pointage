<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\CompanySetting;

class CompanySettingController extends Controller
{
    public function index()
    {
        return CompanySetting::first();
    }

    public function update(Request $request)
    {
        $setting = CompanySetting::first();

        $setting->update([
            'latitude' => $request->latitude,
            'longitude' => $request->longitude,
            'radius' => $request->radius,
        ]);

        return response()->json([
            'message' => 'Settings updated',
            'data' => $setting
        ]);
    }
}