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
        $data = $request->validate([
            'latitude' => 'required|numeric|between:-90,90',
            'longitude' => 'required|numeric|between:-180,180',
            'radius' => 'required|integer|min:1',
        ]);

        // On a new database there is no row yet: create it the first time
        $setting = CompanySetting::firstOrNew();
        $setting->fill($data)->save();

        return response()->json([
            'message' => 'Settings updated',
            'data' => $setting
        ]);
    }
}
