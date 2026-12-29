<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class EmployeeController extends Controller
{
    public function index()
    {
        $employees = User::where('role', 'employee')->get();

        return response()->json($employees);
    }
    
   public function update(Request $request, $id)
{
    $employee = User::findOrFail($id);

    $employee->update([
        'name' => $request->name,
        'email' => $request->email,
    ]);

    return response()->json([
        'message' => 'Employee updated successfully',
        'employee' => $employee
    ]);
}

   public function destroy($id)
{
    $employee = User::findOrFail($id);

    $employee->delete();

    return response()->json([
        'message' => 'Employee deleted successfully'
    ]);
}

    public function store(Request $request)
{
    $request->validate([
        'name' => 'required',
        'email' => 'required|email|unique:users,email',
        'password' => 'required|min:6',
    ]);

    $employee = User::create([
        'name' => $request->name,
        'email' => $request->email,
        'password' => Hash::make($request->password),
        'role' => 'employee',
    ]);

    return response()->json([
        'message' => 'Employee created successfully',
        'employee' => $employee
    ], 201);
}
}