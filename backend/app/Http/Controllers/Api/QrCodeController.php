<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\QrCode;
use Illuminate\Support\Str;
use Illuminate\Http\Request;

class QrCodeController extends Controller
{
    public function current()
{
    $qr = QrCode::where('is_active', true)
        ->latest()
        ->first();

    // Aucun QR actif
    if (!$qr) {
        return $this->generateNewQr();
    }

    // QR expiré
    if (now()->greaterThan($qr->expires_at)) {

        $qr->update([
            'is_active' => false
        ]);

        return $this->generateNewQr();
    }

    return response()->json($qr);
}

private function generateNewQr()
{
    $qr = QrCode::create([
        'code' => Str::random(30),
        'is_active' => true,
        'expires_at' => now()->addMinutes(15)
    ]);

    return response()->json($qr);
}

    public function generate()
    {
        QrCode::where('is_active', true)
            ->update([
                'is_active' => false
            ]);

        $qr = QrCode::create([
            'code' => Str::random(30),
            'is_active' => true,
            'expires_at' => now()->addMinutes(15)
        ]);

        return response()->json($qr);
    }

    public function validateQr(Request $request)
{
    $qr = QrCode::where(
        'code',
        $request->code
    )
    ->where(
        'is_active',
        true
    )
    ->first();

    if (!$qr) {
        return response()->json([
            'valid' => false,
            'message' => 'QR invalide'
        ], 400);
    }

    if (now()->greaterThan($qr->expires_at)) {

        $qr->update([
            'is_active' => false
        ]);

        return response()->json([
            'valid' => false,
            'message' => 'QR expiré'
        ], 400);
    }

    return response()->json([
        'valid' => true
    ]);
}

}