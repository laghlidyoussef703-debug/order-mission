<?php

namespace App\Http\Controllers;

use App\Models\Vehicle;
use Illuminate\Http\Request;

class VehicleController extends Controller
{
    /**
     * Display a listing of the vehicles.
     */
    public function index(Request $request)
    {
        $query = Vehicle::query();

        if ($request->has('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('marque', 'like', "%{$search}%")
                    ->orWhere('type', 'like', "%{$search}%")
                    ->orWhere('matricule', 'like', "%{$search}%")
                    ->orWhere('affectation', 'like', "%{$search}%");
            });
        }

        if ($request->has('etat')) {
            $query->where('etat', $request->input('etat'));
        }

        if ($request->has('affectation')) {
            $query->where('affectation', $request->input('affectation'));
        }

        if ($request->boolean('available_for_mission')) {
            $query->whereDoesntHave('missions', function ($q) {
                $q->where('status', 'in_progress');
            });
        }

        if ($request->input('per_page') === 'all') {
            return response()->json([
                'data' => $query->orderByRaw('CAST(number AS UNSIGNED) ASC')->get(),
            ]);
        }

        $perPage = (int) $request->input('per_page', 15);
        $perPage = min(max($perPage, 1), 500);

        $vehicles = $query->orderByRaw('CAST(number AS UNSIGNED) ASC')->paginate($perPage);

        return response()->json($vehicles);
    }

    /**
     * Store a newly created vehicle in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'number' => ['nullable', 'string', 'max:255'],
            'marque' => ['required', 'string', 'max:255'],
            'type' => ['nullable', 'string', 'max:255'],
            'pf' => ['nullable', 'string', 'max:255'],
            'date_circulation' => ['nullable', 'date'],
            'etat' => ['nullable', 'string', 'max:255'],
            'matricule' => ['required', 'string', 'max:255', 'unique:vehicles,matricule'],
            'prix_acquis' => ['nullable', 'numeric', 'min:0'],
            'affectation' => ['nullable', 'string', 'max:255'],
        ]);

        $vehicle = Vehicle::create($validated);

        return response()->json($vehicle, 201);
    }

    /**
     * Display the specified vehicle.
     */
    public function show(Vehicle $vehicle)
    {
        $vehicle->loadCount('missions');

        return response()->json($vehicle);
    }

    /**
     * Update the specified vehicle in storage.
     */
    public function update(Request $request, Vehicle $vehicle)
    {
        $validated = $request->validate([
            'number' => ['nullable', 'string', 'max:255'],
            'marque' => ['sometimes', 'required', 'string', 'max:255'],
            'type' => ['nullable', 'string', 'max:255'],
            'pf' => ['nullable', 'string', 'max:255'],
            'date_circulation' => ['nullable', 'date'],
            'etat' => ['nullable', 'string', 'max:255'],
            'matricule' => ['sometimes', 'required', 'string', 'max:255', 'unique:vehicles,matricule,' . $vehicle->id],
            'prix_acquis' => ['nullable', 'numeric', 'min:0'],
            'affectation' => ['nullable', 'string', 'max:255'],
        ]);

        $vehicle->update($validated);

        return response()->json($vehicle);
    }

    /**
     * Remove the specified vehicle from storage.
     */
    public function destroy(Vehicle $vehicle)
    {
        if ($vehicle->missions()->exists()) {
            return response()->json([
                'message' => 'Ce véhicule est lié à des missions et ne peut pas être supprimé.',
            ], 422);
        }

        $vehicle->delete();

        return response()->json(['message' => 'Véhicule supprimé avec succès.']);
    }

    /**
     * Get missions linked to this vehicle.
     */
    public function missions(Request $request, Vehicle $vehicle)
    {
        $query = $vehicle->missions()->with(['employee', 'driver']);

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
     * Get statistics for this vehicle.
     */
    public function statistics(Request $request, Vehicle $vehicle)
    {
        $missionsThisMonth = $vehicle->missions()
            ->whereMonth('document_date', now()->month)
            ->whereYear('document_date', now()->year)
            ->count();

        $missionsThisYear = $vehicle->missions()
            ->whereYear('document_date', now()->year)
            ->count();

        $response = [
            'missions_this_month' => $missionsThisMonth,
            'missions_this_year' => $missionsThisYear,
        ];

        if ($request->has('start_date') && $request->has('end_date')) {
            $response['missions_custom_period'] = $vehicle->missions()
                ->whereBetween('document_date', [
                    $request->input('start_date'),
                    $request->input('end_date'),
                ])
                ->count();
        }

        return response()->json($response);
    }
}
