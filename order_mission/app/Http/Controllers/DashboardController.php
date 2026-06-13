<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\Mission;
use App\Models\Vehicle;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    /**
     * Return a summary of key metrics.
     */
    public function summary(Request $request)
    {
        $completedStatuses = ['validated', 'valid'];

        $missionsInProgress = Mission::where('status', 'in_progress')->count();

        $missionsValidatedThisMonth = Mission::whereIn('status', $completedStatuses)
            ->whereMonth('validated_at', now()->month)
            ->whereYear('validated_at', now()->year)
            ->count();

        $missionsThisYear = Mission::whereYear('document_date', now()->year)
            ->count();

        $vehiclesAvailable = Vehicle::whereDoesntHave('missions', function ($q) {
            $q->where('status', 'in_progress');
        })->count();

        $employeesAvailable = Employee::whereDoesntHave('missions', function ($q) {
            $q->where('status', 'in_progress');
        })->whereDoesntHave('drivenMissions', function ($q) {
            $q->where('status', 'in_progress');
        })->count();

        $topVehicles = Mission::query()
            ->selectRaw('vehicle_id, COUNT(*) as missions_count')
            ->whereIn('status', $completedStatuses)
            ->whereNotNull('vehicle_id')
            ->groupBy('vehicle_id')
            ->with('vehicle:id,matricule,type,marque,etat')
            ->orderByDesc('missions_count')
            ->limit(5)
            ->get();

        $maxVehicleMissions = max((int) $topVehicles->max('missions_count'), 1);

        $topVehicles = $topVehicles
            ->filter(fn ($item) => $item->vehicle !== null)
            ->map(function ($item) use ($maxVehicleMissions) {
                return [
                    'id' => $item->vehicle->id,
                    'matricule' => $item->vehicle->matricule,
                    'type' => $item->vehicle->type ?? $item->vehicle->marque,
                    'missions_count' => (int) $item->missions_count,
                    'status' => $item->vehicle->etat,
                    'percentage' => round(((int) $item->missions_count / $maxVehicleMissions) * 100),
                ];
            })
            ->values();

        $topFonctionnaires = Mission::query()
            ->selectRaw('employee_id, COUNT(*) as missions_count')
            ->whereIn('status', $completedStatuses)
            ->whereNotNull('employee_id')
            ->groupBy('employee_id')
            ->with('employee:id,full_name,grade')
            ->orderByDesc('missions_count')
            ->limit(5)
            ->get();

        $maxEmployeeMissions = max((int) $topFonctionnaires->max('missions_count'), 1);

        $topFonctionnaires = $topFonctionnaires
            ->filter(fn ($item) => $item->employee !== null)
            ->map(function ($item) use ($maxEmployeeMissions) {
                $fullName = $item->employee->full_name ?? '';

                return [
                    'id' => $item->employee->id,
                    'full_name' => $fullName,
                    'grade' => $item->employee->grade,
                    'missions_count' => (int) $item->missions_count,
                    'initials' => $this->initials($fullName),
                    'percentage' => round(((int) $item->missions_count / $maxEmployeeMissions) * 100),
                ];
            })
            ->values();

        return response()->json([
            'missions_in_progress' => $missionsInProgress,
            'missions_validated_this_month' => $missionsValidatedThisMonth,
            'missions_this_year' => $missionsThisYear,
            'vehicles_available' => $vehiclesAvailable,
            'employees_available' => $employeesAvailable,
            'top_vehicles' => $topVehicles,
            'top_fonctionnaires' => $topFonctionnaires,
        ]);
    }

    private function initials(?string $fullName): string
    {
        return collect(preg_split('/\s+/', trim((string) $fullName)) ?: [])
            ->filter()
            ->take(2)
            ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
            ->implode('');
    }

    /**
     * Return mission statistics with optional filters.
     */
    public function missions(Request $request)
    {
        $query = Mission::query();

        if ($request->has('start_date') && $request->has('end_date')) {
            $query->whereBetween('document_date', [
                $request->input('start_date'),
                $request->input('end_date'),
            ]);
        }

        if ($request->has('vehicle_id')) {
            $query->where('vehicle_id', $request->input('vehicle_id'));
        }

        if ($request->has('employee_id')) {
            $query->where('employee_id', $request->input('employee_id'));
        }

        if ($request->has('destination')) {
            $query->where('destination', $request->input('destination'));
        }

        if ($request->has('status')) {
            $query->where('status', $request->input('status'));
        }

        $totalMissions = (clone $query)->count();

        $statusCounts = (clone $query)
            ->selectRaw('status, COUNT(*) as count')
            ->groupBy('status')
            ->pluck('count', 'status');

        $statusDefinitions = [
            'in_progress' => [
                'label' => 'En cours',
                'statuses' => ['in_progress'],
            ],
            'validated' => [
                'label' => 'Validées',
                'statuses' => ['validated', 'valid'],
            ],
            'cancelled' => [
                'label' => 'Annulées',
                'statuses' => ['cancelled'],
            ],
        ];

        $statusBreakdown = collect($statusDefinitions)
            ->map(function ($definition, $status) use ($statusCounts, $totalMissions) {
                $count = collect($definition['statuses'])
                    ->sum(fn ($statusValue) => (int) ($statusCounts[$statusValue] ?? 0));

                return [
                    'status' => $status,
                    'label' => $definition['label'],
                    'count' => $count,
                    'percentage' => $totalMissions > 0 ? round(($count / $totalMissions) * 100) : 0,
                ];
            })
            ->values();

        $missionsByVehicle = (clone $query)
            ->selectRaw('vehicle_id, COUNT(*) as count')
            ->whereNotNull('vehicle_id')
            ->groupBy('vehicle_id')
            ->with('vehicle:id,matricule')
            ->get()
            ->mapWithKeys(function ($item) {
                return [$item->vehicle->matricule ?? 'N/A' => $item->count];
            });

        $missionsByEmployee = (clone $query)
            ->selectRaw('employee_id, COUNT(*) as count')
            ->whereNotNull('employee_id')
            ->groupBy('employee_id')
            ->with('employee:id,full_name')
            ->get()
            ->mapWithKeys(function ($item) {
                return [$item->employee->full_name ?? 'N/A' => $item->count];
            });

        $missionsByDestination = (clone $query)
            ->selectRaw('destination, COUNT(*) as count')
            ->groupBy('destination')
            ->pluck('count', 'destination');

        return response()->json([
            'total_missions' => $totalMissions,
            'validated_missions' => (int) (($statusCounts['validated'] ?? 0) + ($statusCounts['valid'] ?? 0)),
            'status_breakdown' => $statusBreakdown,
            'missions_by_vehicle' => $missionsByVehicle,
            'missions_by_employee' => $missionsByEmployee,
            'missions_by_destination' => $missionsByDestination,
        ]);
    }
}
