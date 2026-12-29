<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class EmployeeController extends Controller
{
    private const MESSAGES = [
        'name.required' => 'Le nom est obligatoire',
        'email.required' => "L'adresse e-mail est obligatoire",
        'email.email' => "L'adresse e-mail n'est pas valide",
        'email.unique' => 'Cette adresse e-mail est déjà utilisée',
        'password.required' => 'Le mot de passe est obligatoire',
        'password.min' => 'Le mot de passe doit contenir au moins 6 caractères',
    ];

    public function index()
    {
        $employees = User::where('role', 'employee')->get();

        return response()->json($employees);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'password' => 'required|string|min:6',
        ], self::MESSAGES);

        $employee = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'role' => 'employee',
        ]);

        return response()->json([
            'message' => 'Employee created successfully',
            'employee' => $employee
        ], 201);
    }

    public function update(Request $request, $id)
    {
        $employee = $this->findEmployee($id);

        $employee->update($request->validate([
            'name' => 'required|string|max:255',
            'email' => [
                'required', 'email', 'max:255',
                Rule::unique('users', 'email')->ignore($employee->id),
            ],
        ], self::MESSAGES));

        return response()->json([
            'message' => 'Employee updated successfully',
            'employee' => $employee
        ]);
    }

    public function destroy($id)
    {
        $this->findEmployee($id)->delete();

        return response()->json([
            'message' => 'Employee deleted successfully'
        ]);
    }

    /** Admin accounts answer 404 here, so this page can never change them */
    private function findEmployee($id): User
    {
        return User::where('role', 'employee')->findOrFail($id);
    }
}
