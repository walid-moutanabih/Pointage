<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Absence;
use App\Services\AbsenceGenerator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class AbsenceController extends Controller
{
    public function index()
    {
        return Absence::with('user')->get();
    }

    public function generate(AbsenceGenerator $generator)
    {
        return response()->json([
            'message' => 'Absences générées',
            'created' => $generator->generateForToday()
        ]);
    }

    public function justify(Request $request)
    {
        $data = $request->validate([
            'absence_id' => 'required|integer',
            'reason' => 'required|string|max:1000',
            'document' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:2048',
        ], [
            'reason.required' => 'Le motif est obligatoire',
            'document.uploaded' => 'Le document ne doit pas dépasser 2 Mo',
            'document.mimes' => 'Le document doit être un PDF, un JPG ou un PNG',
            'document.max' => 'Le document ne doit pas dépasser 2 Mo',
        ]);

        // Only the employee's own absences
        $absence = Absence::where('user_id', $request->user()->id)
            ->findOrFail($data['absence_id']);

        if (!in_array($absence->status, ['non_justifiee', 'en_attente'], true)) {
            return response()->json([
                'message' => 'Cette absence a déjà été traitée'
            ], 400);
        }

        // Private disk: these files must not be reachable by a public link
        $filePath = $request->hasFile('document')
            ? $request->file('document')->store('justifications', 'local')
            : $absence->justification_file;

        $absence->update([
            'status' => 'en_attente',
            'reason' => $data['reason'],
            'justification_file' => $filePath
        ]);

        return response()->json([
            'message' => 'Justification envoyée'
        ]);
    }

    public function document($id)
    {
        $path = Absence::findOrFail($id)->justification_file;

        // Files sent before this change are still on the public disk
        foreach (['local', 'public'] as $disk) {
            if ($path && Storage::disk($disk)->exists($path)) {
                return Storage::disk($disk)->response($path);
            }
        }

        return response()->json(['message' => 'Document introuvable'], 404);
    }

   public function employeeAbsences($userId)
{
    return Absence::where(
        'user_id',
        $userId
    )
    ->orderByDesc('date')
    ->get();
}

    public function approve($id)
    {
        $absence = Absence::findOrFail($id);

        $absence->update([
            'status' => 'justifiee'
        ]);

        return response()->json([
            'message' => 'Absence justifiée'
        ]);
    }

    public function convertToLeave($id)
    {
        $absence = Absence::findOrFail($id);

        if ($absence->status === 'conge') {

            return response()->json([
                'message' => 'Cette absence est déjà transformée en congé'
            ], 400);
        }

        $user = $absence->user;

        if ($user->leave_balance <= 0) {

            return response()->json([
                'message' => 'Solde de congé insuffisant'
            ], 400);
        }

        $user->decrement('leave_balance');

        $absence->update([
            'status' => 'conge'
        ]);

        return response()->json([
            'message' => 'Transformée en congé',
            'remaining_leave_days' => $user->fresh()->leave_balance
        ]);
    }
    
    public function reject($id)
{
    $absence = Absence::findOrFail($id);

    $absence->update([
        'status' => 'non_justifiee'
    ]);

    return response()->json([
        'message' => 'Justification refusée'
    ]);
}

    public function convertToMissingHours($id)
    {
        $absence = Absence::findOrFail($id);

        $absence->update([
            'status' => 'heures_manquantes'
        ]);

        return response()->json([
            'message' => 'Transformée en heures manquantes'
        ]);
    }
}
