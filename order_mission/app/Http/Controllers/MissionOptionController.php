<?php

namespace App\Http\Controllers;

use App\Models\MissionOption;
use Illuminate\Http\Request;

class MissionOptionController extends Controller
{
    /**
     * Display a listing of the mission options.
     */
    public function index(Request $request)
    {
        $query = MissionOption::query();

        if ($request->has('type')) {
            $query->ofType($request->input('type'));
        }

        if ($request->boolean('active_only')) {
            $query->active();
        }

        $options = $query->orderBy('type')->orderBy('name')->get();

        return response()->json($options);
    }

    /**
     * Store a newly created mission option in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'type' => ['required', 'in:affectation,destination,transport_method,mission_object,grade'],
            'name' => ['required', 'string', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $option = MissionOption::create($validated);

        return response()->json($option, 201);
    }

    /**
     * Display the specified mission option.
     */
    public function show(MissionOption $missionOption)
    {
        return response()->json($missionOption);
    }

    /**
     * Update the specified mission option in storage.
     */
    public function update(Request $request, MissionOption $missionOption)
    {
        $validated = $request->validate([
            'type' => ['sometimes', 'in:affectation,destination,transport_method,mission_object,grade'],
            'name' => ['sometimes', 'string', 'max:255'],
            'is_active' => ['sometimes', 'boolean'],
        ]);

        $missionOption->update($validated);

        return response()->json($missionOption);
    }

    /**
     * Remove the specified mission option from storage.
     */
    public function destroy(MissionOption $missionOption)
    {
        $missionOption->delete();

        return response()->json(['message' => 'Mission option deleted successfully.']);
    }

    /**
     * Deactivate the specified mission option.
     */
    public function deactivate(MissionOption $missionOption)
    {
        $missionOption->update(['is_active' => false]);

        return response()->json([
            'message' => 'Mission option deactivated successfully.',
            'option' => $missionOption->fresh(),
        ]);
    }
}
