<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\Mission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class EmployeeController extends Controller
{
    /**
     * Display a listing of the employees.
     */
    public function index(Request $request)
    {
        $query = Employee::query();

        if ($request->has('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('full_name', 'like', "%{$search}%")
                    ->orWhere('cin', 'like', "%{$search}%")
                    ->orWhere('ppr', 'like', "%{$search}%")
                    ->orWhere('grade', 'like', "%{$search}%")
                    ->orWhere('affectation', 'like', "%{$search}%")
                    ->orWhere('fonction', 'like', "%{$search}%");
            });
        }

        if ($request->has('grade')) {
            $query->where('grade', $request->input('grade'));
        }

        if ($request->has('affectation')) {
            $query->where('affectation', $request->input('affectation'));
        }

        if ($request->has('fonction')) {
            $query->where('fonction', $request->input('fonction'));
        }

        if ($request->boolean('available_for_mission')) {
            $query->whereDoesntHave('missions', function ($q) {
                $q->where('status', 'in_progress');
            })->whereDoesntHave('drivenMissions', function ($q) {
                $q->where('status', 'in_progress');
            });
        }

        if ($request->input('per_page') === 'all') {
            return response()->json([
                'data' => $query->orderBy('full_name', 'asc')->get(),
            ]);
        }

        $perPage = (int) $request->input('per_page', 15);
        $perPage = min(max($perPage, 1), 500);

        $employees = $query->orderBy('full_name', 'asc')->paginate($perPage);

        return response()->json($employees);
    }

    /**
     * Store a newly created employee in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'full_name' => ['required', 'string', 'max:255'],
            'cin' => ['nullable', 'string', 'max:255', 'unique:employees,cin'],
            'ppr' => ['nullable', 'string', 'max:255', 'unique:employees,ppr'],
            'grade' => ['nullable', 'string', 'max:255'],
            'affectation' => ['nullable', 'string', 'max:255'],
            'fonction' => ['nullable', 'string', 'max:255'],
        ]);

        $employee = Employee::create($validated);

        if (! empty($validated['cin'])) {
            $employee->forceFill([
                'password' => Hash::make($validated['cin']),
                'must_change_password' => true,
            ])->save();
        }

        return response()->json($employee, 201);
    }

    /**
     * Display the specified employee.
     */
    public function show(Employee $employee)
    {
        $employee->loadCount(['missions', 'drivenMissions']);

        return response()->json($employee);
    }

    /**
     * Update the specified employee in storage.
     */
    public function update(Request $request, Employee $employee)
    {
        $validated = $request->validate([
            'affectation' => ['nullable', 'string', 'max:255'],
            'fonction' => ['nullable', 'string', 'max:255'],
        ]);

        $employee->update($validated);

        return response()->json($employee);
    }

    /**
     * Remove the specified employee from storage.
     */
    public function destroy(Employee $employee)
    {
        if ($employee->missions()->exists() || $employee->drivenMissions()->exists()) {
            return response()->json([
                'message' => 'Ce fonctionnaire est lié à des missions et ne peut pas être supprimé.',
            ], 422);
        }

        $employee->delete();

        return response()->json(['message' => 'Fonctionnaire supprimé avec succès.']);
    }

    /**
     * Get missions linked to this employee.
     */
    public function missions(Request $request, Employee $employee)
    {
        $query = Mission::where(function ($q) use ($employee) {
            $q->where('employee_id', $employee->id)
                ->orWhere('driver_id', $employee->id);
        })->with(['vehicle', 'driver', 'parentMission']);

        if ($request->has('period')) {
            $period = $request->input('period');
            if ($period === 'month') {
                $query->whereMonth('document_date', now()->month)
                    ->whereYear('document_date', now()->year);
            } elseif ($period === 'year') {
                $query->whereYear('document_date', now()->year);
            }
        }

        if ($request->has('start_date') && $request->has('end_date')) {
            $query->whereBetween('document_date', [
                $request->input('start_date'),
                $request->input('end_date'),
            ]);
        }

        $missions = $query->latest()->paginate(15);

        return response()->json($missions);
    }

    /**
     * Get statistics for this employee.
     */
    public function statistics(Request $request, Employee $employee)
    {
        $missionsQuery = Mission::where(function ($q) use ($employee) {
            $q->where('employee_id', $employee->id)
                ->orWhere('driver_id', $employee->id);
        });

        $missionsThisMonth = (clone $missionsQuery)
            ->whereMonth('document_date', now()->month)
            ->whereYear('document_date', now()->year)
            ->count();

        $missionsThisYear = (clone $missionsQuery)
            ->whereYear('document_date', now()->year)
            ->count();

        $response = [
            'missions_this_month' => $missionsThisMonth,
            'missions_this_year' => $missionsThisYear,
        ];

        if ($request->has('start_date') && $request->has('end_date')) {
            $response['missions_custom_period'] = (clone $missionsQuery)
                ->whereBetween('document_date', [
                    $request->input('start_date'),
                    $request->input('end_date'),
                ])
                ->count();
        }

        return response()->json($response);
    }
}
