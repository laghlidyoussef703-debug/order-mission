<?php

namespace App\Http\Controllers;

use App\Models\Mission;
use Illuminate\Http\Request;

class EmployeeMissionController extends Controller
{
    public function index(Request $request)
    {
        $missions = Mission::where('employee_id', $request->user()->id)
            ->with(['vehicle', 'driver'])
            ->latest()
            ->paginate((int) $request->input('per_page', 15));

        return response()->json($missions);
    }

    public function show(Request $request, Mission $mission)
    {
        $this->abortUnlessOwnMission($request, $mission);

        $mission->load(['employee', 'vehicle', 'driver']);

        return response()->json($mission);
    }

    public function pdf(Request $request, Mission $mission)
    {
        $this->abortUnlessOwnMission($request, $mission);

        return app(MissionController::class)->pdf($mission);
    }

    private function abortUnlessOwnMission(Request $request, Mission $mission): void
    {
        if ((int) $mission->employee_id !== (int) $request->user()->id) {
            abort(response()->json([
                'message' => 'Mission introuvable.',
            ], 404));
        }
    }
}
