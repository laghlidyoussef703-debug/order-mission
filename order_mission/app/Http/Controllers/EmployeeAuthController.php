<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class EmployeeAuthController extends Controller
{
    public function activate(Request $request)
    {
        $validated = $request->validate([
            'ppr' => ['required', 'string'],
            'cin' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $employee = Employee::where('ppr', $validated['ppr'])->first();

        if (! $employee || ! hash_equals((string) $employee->cin, (string) $validated['cin'])) {
            throw ValidationException::withMessages([
                'ppr' => 'PPR ou CIN incorrect.',
            ]);
        }

        if (! $employee->must_change_password) {
            throw ValidationException::withMessages([
                'ppr' => 'Ce compte est déjà activé. Connectez-vous avec votre mot de passe.',
            ]);
        }

        $employee->forceFill([
            'password' => Hash::make($validated['password']),
            'must_change_password' => false,
        ])->save();

        return response()->json([
            'message' => 'Compte fonctionnaire activé avec succès. Vous pouvez maintenant vous connecter.',
        ]);
    }

    public function login(Request $request)
    {
        $validated = $request->validate([
            'ppr' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $employee = Employee::where('ppr', $validated['ppr'])->first();

        if (! $employee || ! $employee->password || ! Hash::check($validated['password'], $employee->password)) {
            throw ValidationException::withMessages([
                'ppr' => __('auth.failed'),
            ]);
        }

        if ($employee->must_change_password) {
            return response()->json([
                'message' => 'Activation du compte requise avant la connexion.',
                'activation_required' => true,
            ], 403);
        }

        $employee->forceFill([
            'last_login_at' => now(),
        ])->save();

        $token = $employee->createToken('employee-api-token')->plainTextToken;

        return response()->json([
            'message' => 'Connexion fonctionnaire réussie.',
            'employee' => $employee,
            'token' => $token,
        ]);
    }

    public function me(Request $request)
    {
        return response()->json([
            'employee' => $request->user(),
        ]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json([
            'message' => 'Déconnexion réussie.',
        ]);
    }
}
