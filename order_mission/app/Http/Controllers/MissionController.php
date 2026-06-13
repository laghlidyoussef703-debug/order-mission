<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Models\Mission;
use App\Models\Vehicle;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Picqer\Barcode\BarcodeGeneratorPNG;

class MissionController extends Controller
{
    /**
     * Display a listing of the missions.
     */
    public function index(Request $request)
    {
        $query = Mission::with(['employee', 'vehicle', 'driver', 'parentMission', 'childMissions', 'user']);

        if ($request->has('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('mission_number', 'like', "%{$search}%")
                    ->orWhere('destination', 'like', "%{$search}%")
                    ->orWhere('mission_object', 'like', "%{$search}%")
                    ->orWhereHas('employee', function ($eq) use ($search) {
                        $eq->where('full_name', 'like', "%{$search}%");
                    })
                    ->orWhereHas('vehicle', function ($vq) use ($search) {
                        $vq->where('matricule', 'like', "%{$search}%");
                    })
                    ->orWhereHas('driver', function ($dq) use ($search) {
                        $dq->where('full_name', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->has('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->has('employee_id')) {
            $query->where('employee_id', $request->input('employee_id'));
        }

        if ($request->has('vehicle_id')) {
            $query->where('vehicle_id', $request->input('vehicle_id'));
        }

        if ($request->has('driver_id')) {
            $query->where('driver_id', $request->input('driver_id'));
        }

        if ($request->has('destination')) {
            $query->where('destination', $request->input('destination'));
        }

        if ($request->has('date')) {
            $query->whereDate('document_date', $request->input('date'));
        }

        if ($request->has('start_date') && $request->has('end_date')) {
            $query->whereBetween('document_date', [
                $request->input('start_date'),
                $request->input('end_date'),
            ]);
        }

        if ($request->input('per_page') === 'all') {
            return response()->json([
                'data' => $query->latest()->get(),
            ]);
        }

        $perPage = (int) $request->input('per_page', 15);
        $perPage = min(max($perPage, 1), 500);

        $missions = $query->latest()->paginate($perPage);

        return response()->json($missions);
    }

    /**
     * Store a newly created mission in storage.
     *
     * Creates one mission per participant, all linked by a common group_reference.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'destination' => ['required', 'string', 'max:255'],
            'vehicle_id' => ['nullable', 'exists:vehicles,id'],
            'document_date' => ['required', 'date'],
            'document_time' => ['nullable', 'date_format:H:i'],
            'driver_type' => ['required', 'string', 'in:self,chauffeur'],
            'driver_id' => ['nullable', 'required_if:driver_type,chauffeur', 'exists:employees,id'],
            'persons_on_board' => ['nullable', 'string'],
            'compte_depart' => ['nullable', 'string', 'max:255'],
            'observations' => ['nullable', 'string'],
            'participants' => ['required', 'array', 'min:1'],
            'participants.*.employee_id' => ['required', 'exists:employees,id'],
            'participants.*.mission_object' => ['nullable', 'string'],
        ]);

        $vehicle = !empty($validated['vehicle_id']) ? Vehicle::findOrFail($validated['vehicle_id']) : null;
        $groupReference = 'GRP-' . now()->format('Ymd') . '-' . strtoupper(Str::random(6));

        // Collect all unique employee IDs to check availability
        $employeeIdsToCheck = collect($validated['participants'])
            ->pluck('employee_id')
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        $driverId = $validated['driver_type'] === 'chauffeur' && !empty($validated['driver_id'])
            ? (int) $validated['driver_id']
            : null;

        if ($driverId && ! $employeeIdsToCheck->contains($driverId)) {
            $employeeIdsToCheck->push($driverId);
        }

        // Check employee availability
        foreach ($employeeIdsToCheck as $employeeId) {
            $employee = Employee::find($employeeId);
            $hasInProgress = Mission::where(function ($q) use ($employeeId) {
                $q->where('employee_id', $employeeId)
                    ->orWhere('driver_id', $employeeId);
            })->where('status', 'in_progress')->exists();

            if ($hasInProgress) {
                return response()->json([
                    'message' => "Le fonctionnaire {$employee->full_name} est déjà dans une mission en cours.",
                ], 422);
            }
        }

        // Check vehicle availability
        if ($vehicle) {
            $vehicleHasInProgress = Mission::where('vehicle_id', $vehicle->id)
                ->where('status', 'in_progress')
                ->exists();

            if ($vehicleHasInProgress) {
                return response()->json([
                    'message' => 'Ce véhicule est déjà affecté à une mission en cours.',
                ], 422);
            }
        }

        $createdMissions = [];
        $chauffeurMission = null;

        DB::transaction(function () use ($validated, $vehicle, $groupReference, &$createdMissions, &$chauffeurMission) {
            foreach ($validated['participants'] as $participant) {
                $employee = Employee::findOrFail($participant['employee_id']);
                $missionNumber = $this->generateMissionNumber($validated['document_date']);
                $verificationToken = $this->generateVerificationToken();

                $mission = Mission::create([
                    'mission_number' => $missionNumber,
                    'verification_token' => $verificationToken,
                    'employee_id' => $employee->id,
                    'vehicle_id' => $vehicle?->id,
                    'driver_id' => $validated['driver_type'] === 'chauffeur' ? $validated['driver_id'] : null,
                    'parent_mission_id' => null,
                    'full_name' => $employee->full_name,
                    'grade' => $employee->grade,
                    'affectation' => $employee->affectation,
                    'destination' => $validated['destination'],
                    'transport_method' => $vehicle?->matricule,
                    'transport_details' => null,
                    'mission_object' => $participant['mission_object'] ?? null,
                    'document_date' => $validated['document_date'],
                    'document_time' => $validated['document_time'] ?? null,
                    'persons_on_board' => $validated['persons_on_board'] ?? null,
                    'observations' => $validated['observations'] ?? null,
                    'compte_depart' => $validated['compte_depart'] ?? null,
                    'compte_arrivee' => null,
                    'return_date' => null,
                    'return_time' => null,
                    'return_datetime' => null,
                    'status' => 'in_progress',
                    'created_by' => Auth::id(),
                    'group_reference' => $groupReference,
                ]);

                $createdMissions[] = $mission;
            }

            // Automatic chauffeur mission
            if ($validated['driver_type'] === 'chauffeur' && !empty($validated['driver_id'])) {
                $chauffeurEmployeeId = (int) $validated['driver_id'];
                $chauffeurParticipantIndex = null;

                foreach ($validated['participants'] as $idx => $participant) {
                    if ((int) $participant['employee_id'] === $chauffeurEmployeeId) {
                        $chauffeurParticipantIndex = $idx;
                        break;
                    }
                }

                if ($chauffeurParticipantIndex !== null) {
                    $chauffeurMission = $createdMissions[$chauffeurParticipantIndex];

                    if (blank($chauffeurMission->mission_object)) {
                        $chauffeurMission->update(['mission_object' => 'Conduite du véhicule']);
                        $chauffeurMission->refresh();
                    }
                } else {
                    $chauffeur = Employee::findOrFail($validated['driver_id']);
                    $missionNumber = $this->generateMissionNumber($validated['document_date']);
                    $verificationToken = $this->generateVerificationToken();
                    $missionObject = 'Conduite du véhicule';

                    $chauffeurMission = Mission::create([
                        'mission_number' => $missionNumber,
                        'verification_token' => $verificationToken,
                        'employee_id' => $chauffeur->id,
                        'vehicle_id' => $vehicle?->id,
                        'driver_id' => $chauffeur->id,
                        'parent_mission_id' => null,
                        'full_name' => $chauffeur->full_name,
                        'grade' => $chauffeur->grade,
                        'affectation' => $chauffeur->affectation,
                        'destination' => $validated['destination'],
                        'transport_method' => $vehicle?->matricule,
                        'transport_details' => null,
                        'mission_object' => $missionObject,
                        'document_date' => $validated['document_date'],
                        'document_time' => $validated['document_time'] ?? null,
                        'persons_on_board' => $validated['persons_on_board'] ?? null,
                        'observations' => $validated['observations'] ?? null,
                        'compte_depart' => $validated['compte_depart'] ?? null,
                        'compte_arrivee' => null,
                        'return_date' => null,
                        'return_time' => null,
                        'return_datetime' => null,
                        'status' => 'in_progress',
                        'created_by' => Auth::id(),
                        'group_reference' => $groupReference,
                    ]);
                }
            }
        });

        $response = [
            'message' => 'Missions créées avec succès.',
            'missions' => collect($createdMissions)->map(fn ($m) => $m->fresh(['employee', 'vehicle', 'driver'])),
            'group_reference' => $groupReference,
        ];

        if ($chauffeurMission) {
            $response['chauffeur_mission'] = $chauffeurMission->fresh(['employee', 'vehicle', 'driver']);
        }

        return response()->json($response, 201);
    }

    /**
     * Display the specified mission.
     */
    public function show(Mission $mission)
    {
        $mission->load(['employee', 'vehicle', 'driver', 'parentMission', 'childMissions', 'user']);

        if ($mission->group_reference) {
            $relatedMissions = Mission::where('group_reference', $mission->group_reference)
                ->where('id', '!=', $mission->id)
                ->with(['employee', 'vehicle'])
                ->get();

            $mission->setRelation('relatedMissions', $relatedMissions);
        }

        return response()->json(array_merge(
            $mission->toArray(),
            $this->buildVerificationAssets($mission)
        ));
    }

    /**
     * Update the specified mission in storage.
     */
    public function update(Request $request, Mission $mission)
    {
        $validated = $request->validate([
            'destination' => ['sometimes', 'required', 'string', 'max:255'],
            'document_date' => ['sometimes', 'required', 'date'],
            'document_time' => ['nullable', 'date_format:H:i'],
            'mission_object' => ['nullable', 'string'],
            'return_datetime' => ['nullable', 'date'],
            'requisition_number' => ['nullable', 'string', 'max:255'],
            'observations' => ['nullable', 'string'],
            'persons_on_board' => ['nullable', 'string'],
            'return_date' => ['nullable', 'date'],
            'return_time' => ['nullable', 'date_format:H:i'],
            'compte_depart' => ['nullable', 'string', 'max:255'],
            'compte_arrivee' => ['nullable', 'string', 'max:255'],
        ]);

        $mission->update($validated);

        return response()->json($mission->fresh(['employee', 'vehicle', 'driver', 'parentMission', 'childMissions']));
    }

    /**
     * Remove the specified mission from storage.
     */
    public function destroy(Mission $mission)
    {
        $mission->delete();

        return response()->json(['message' => 'Mission supprimée avec succès.']);
    }

    /**
     * Cancel the specified mission.
     */
    public function cancel(Request $request, Mission $mission)
    {
        $mission->update(['status' => 'cancelled']);

        if ($request->boolean('cancel_children')) {
            $mission->childMissions()->update(['status' => 'cancelled']);
        }

        if ($request->boolean('cancel_group') && $mission->group_reference) {
            Mission::where('group_reference', $mission->group_reference)
                ->where('id', '!=', $mission->id)
                ->update(['status' => 'cancelled']);
        }

        return response()->json([
            'message' => 'Mission annulée avec succès.',
            'mission' => $mission->fresh(['employee', 'vehicle', 'driver', 'parentMission', 'childMissions']),
        ]);
    }

    /**
     * Validate a group of missions by group_reference.
     */
    public function validateGroup(Request $request, string $groupReference)
    {
        $validated = $request->validate([
            'return_date' => ['required', 'date'],
            'return_time' => ['nullable', 'date_format:H:i'],
            'compte_arrivee' => ['nullable', 'string', 'max:255'],
            'observations' => ['nullable', 'string'],
        ]);

        $missions = Mission::where('group_reference', $groupReference)
            ->where('status', 'in_progress')
            ->get();

        if ($missions->isEmpty()) {
            return response()->json([
                'message' => 'Aucune mission en cours trouvée pour ce groupe.',
            ], 404);
        }

        $updateData = [
            'status' => 'validated',
            'return_date' => $validated['return_date'],
            'compte_arrivee' => $validated['compte_arrivee'] ?? null,
            'validated_at' => now(),
        ];

        if (array_key_exists('return_time', $validated)) {
            $updateData['return_time'] = $validated['return_time'];
        }

        if (!empty($validated['observations'])) {
            $updateData['observations'] = $validated['observations'];
        }

        foreach ($missions as $mission) {
            $mission->update($updateData);
        }

        return response()->json([
            'message' => 'Missions validées avec succès.',
            'missions' => $missions->fresh(['employee', 'vehicle', 'driver']),
        ]);
    }

    /**
     * Validate a single mission.
     */
    public function validateMission(Request $request, Mission $mission)
    {
        $validated = $request->validate([
            'return_date' => ['required', 'date'],
            'return_time' => ['nullable', 'date_format:H:i'],
            'compte_arrivee' => ['nullable', 'string', 'max:255'],
            'observations' => ['nullable', 'string'],
        ]);

        if ($mission->status !== 'in_progress') {
            return response()->json([
                'message' => 'Cette mission n\'est pas en cours.',
            ], 422);
        }

        $updateData = [
            'status' => 'validated',
            'return_date' => $validated['return_date'],
            'compte_arrivee' => $validated['compte_arrivee'] ?? null,
            'validated_at' => now(),
        ];

        if (array_key_exists('return_time', $validated)) {
            $updateData['return_time'] = $validated['return_time'];
        }

        if (!empty($validated['observations'])) {
            $updateData['observations'] = $validated['observations'];
        }

        $mission->update($updateData);

        return response()->json([
            'message' => 'Mission validée avec succès.',
            'mission' => $mission->fresh(['employee', 'vehicle', 'driver']),
        ]);
    }

    /**
     * Generate a PDF for the specified mission.
     */
    public function pdf(Mission $mission)
    {
        $mission->load(['employee', 'vehicle', 'driver', 'user']);

        $missionNumberWithHyphens = str_replace('/', '-', $mission->mission_number);

        // Generate barcode PNG and base64 encode it
        try {
            $barcodeValue = (string) $mission->mission_number;
            $barcodePng = $this->makeQuietZoneBarcodePng($barcodeValue);

            \Log::info('PDF_BARCODE_FINAL', [
                'mission_id' => $mission->id,
                'visible_number' => $mission->mission_number,
                'barcode_input' => $barcodeValue,
                'barcode_type' => 'CODE_128_PNG_WITH_QUIET_ZONE',
            ]);
            $barcodeBase64 = 'data:image/png;base64,' . base64_encode($barcodePng);
        } catch (\Throwable $e) {
            \Log::error('Barcode generation failed for mission ' . $mission->mission_number, [
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'message' => 'Échec de la génération du code-barres pour le PDF.',
                'error' => $e->getMessage(),
            ], 500);
        }

        // Generate QR code SVG and base64 encode it
        try {
            $verifyUrl = rtrim(config('app.url'), '/') . '/verify/' . $missionNumberWithHyphens . '/' . $mission->verification_token;

            $qrRenderer = new ImageRenderer(
                new RendererStyle(150),
                new SvgImageBackEnd()
            );
            $qrWriter = new Writer($qrRenderer);
            $qrSvg = $qrWriter->writeString($verifyUrl);
            $qrCodeBase64 = 'data:image/svg+xml;base64,' . base64_encode($qrSvg);
        } catch (\Throwable $e) {
            \Log::error('QR code generation failed for mission ' . $mission->mission_number, [
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'message' => 'Échec de la génération du QR code pour le PDF.',
                'error' => $e->getMessage(),
            ], 500);
        }

        // Find chauffeur mission number in the same group
        $chauffeurMissionNumber = null;
        if ($mission->group_reference) {
            $chauffeurMission = Mission::where('group_reference', $mission->group_reference)
                ->where('id', '!=', $mission->id)
                ->whereNotNull('driver_id')
                ->whereColumn('employee_id', 'driver_id')
                ->first();
            $chauffeurMissionNumber = $chauffeurMission?->mission_number;
        }

        // Generate PDF with mPDF
        try {
            $mpdf = new \Mpdf\Mpdf([
                'mode' => 'utf-8',
                'format' => [215.9, 279.4],
                'orientation' => 'P',
                'autoScriptToLang' => true,
                'autoLangToFont' => true,
                'useOTL' => 0xFF,
                'useKashida' => 75,
                'margin_left' => 0,
                'margin_right' => 0,
                'margin_top' => 0,
                'margin_bottom' => 0,
            ]);

            $html = view('pdfs.mission_order', compact(
                'mission',
                'barcodeBase64',
                'qrCodeBase64',
                'chauffeurMissionNumber'
            ))->render();

            $mpdf->WriteHTML($html);

            $safeMissionNumber = $missionNumberWithHyphens;

            return response($mpdf->Output('', 'S'), 200)
                ->header('Content-Type', 'application/pdf')
                ->header('Content-Disposition', 'inline; filename="ordre-de-mission-'.$safeMissionNumber.'.pdf"');
        } catch (\Throwable $e) {
            \Log::error('PDF generation failed for mission ' . $mission->mission_number, [
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'message' => 'Échec de la génération du PDF.',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Verify a mission using its number and verification token (API).
     */
    public function verify(string $missionNumber, string $verificationToken)
    {
        $normalizedMissionNumber = str_replace('-', '/', $missionNumber);

        $mission = Mission::with(['employee', 'vehicle', 'driver'])
            ->where('mission_number', $normalizedMissionNumber)
            ->where('verification_token', $verificationToken)
            ->first();

        if (! $mission) {
            return response()->json([
                'valid' => false,
                'message' => 'Invalid mission document.',
            ], 404);
        }

        return response()->json([
            'valid' => in_array($mission->status, ['valid', 'validated'], true),
            'mission' => [
                'mission_number' => $mission->mission_number,
                'full_name' => $mission->full_name ?? $mission->employee?->full_name,
                'grade' => $mission->grade ?? $mission->employee?->grade,
                'affectation' => $mission->affectation ?? $mission->employee?->affectation,
                'destination' => $mission->destination,
                'transport_method' => $mission->transport_method ?? $mission->vehicle?->matricule,
                'mission_object' => $mission->mission_object,
                'document_date' => $mission->document_date->format('Y-m-d'),
                'status' => $mission->status,
            ],
        ]);
    }

    /**
     * Generate a unique mission number in format NN/MM/YYYY.
     * NN = monthly sequence (classement), MM = month, YYYY = year.
     */
    private function generateMissionNumber(string $documentDate = null): string
    {
        $date = \Carbon\Carbon::parse($documentDate ?? now());
        $month = $date->format('m');
        $year = $date->format('Y');

        $count = Mission::whereYear('document_date', $year)
            ->whereMonth('document_date', $month)
            ->count();

        $sequence = $count + 1;

        $missionNumber = sprintf('%02d/%s/%s', $sequence, $month, $year);

        while (Mission::where('mission_number', $missionNumber)->exists()) {
            $sequence++;
            $missionNumber = sprintf('%02d/%s/%s', $sequence, $month, $year);
        }

        return $missionNumber;
    }

    /**
     * Generate a unique verification token.
     */
    private function generateVerificationToken(): string
    {
        do {
            $token = Str::random(12);
        } while (Mission::where('verification_token', $token)->exists());

        return $token;
    }

    private function buildVerificationAssets(Mission $mission): array
    {
        $missionNumberWithHyphens = str_replace('/', '-', $mission->mission_number);
        $verificationUrl = rtrim(config('app.url'), '/') . '/verify/' . $missionNumberWithHyphens . '/' . $mission->verification_token;

        $barcodeValue = (string) $mission->mission_number;
        $barcodePng = $this->makeQuietZoneBarcodePng($barcodeValue);
        $barcodeBase64 = 'data:image/png;base64,' . base64_encode($barcodePng);

        $qrRenderer = new ImageRenderer(
            new RendererStyle(150),
            new SvgImageBackEnd()
        );
        $qrWriter = new Writer($qrRenderer);
        $qrSvg = $qrWriter->writeString($verificationUrl);
        $qrCodeBase64 = 'data:image/svg+xml;base64,' . base64_encode($qrSvg);

        return [
            'verification_token' => $mission->verification_token,
            'verification_url' => $verificationUrl,
            'qr_code_base64' => $qrCodeBase64,
            'barcode_base64' => $barcodeBase64,
            'qrCodeBase64' => $qrCodeBase64,
            'barcodeBase64' => $barcodeBase64,
        ];
    }

    private function makeQuietZoneBarcodePng(string $barcodeValue): string
    {
        $generator = new BarcodeGeneratorPNG();
        $rawBarcode = $generator->getBarcode(
            $barcodeValue,
            $generator::TYPE_CODE_128,
            4,
            160
        );

        $barcodeImage = imagecreatefromstring($rawBarcode);
        if ($barcodeImage === false) {
            throw new \RuntimeException('Unable to create barcode image from generated PNG.');
        }

        $barcodeWidth = imagesx($barcodeImage);
        $barcodeHeight = imagesy($barcodeImage);
        $marginX = 100;
        $marginY = 40;

        $canvas = imagecreatetruecolor(
            $barcodeWidth + ($marginX * 2),
            $barcodeHeight + ($marginY * 2)
        );

        $white = imagecolorallocate($canvas, 255, 255, 255);
        imagefill($canvas, 0, 0, $white);

        imagecopy(
            $canvas,
            $barcodeImage,
            $marginX,
            $marginY,
            0,
            0,
            $barcodeWidth,
            $barcodeHeight
        );

        ob_start();
        imagepng($canvas);
        $barcodePngWithQuietZone = ob_get_clean();

        imagedestroy($barcodeImage);
        imagedestroy($canvas);

        if ($barcodePngWithQuietZone === false) {
            throw new \RuntimeException('Unable to encode barcode PNG with quiet zone.');
        }

        return $barcodePngWithQuietZone;
    }

    private function pngDataUriForPdf(string $path): string
    {
        $contents = file_get_contents($path);

        if ($contents === false) {
            throw new \RuntimeException('Unable to read PDF background template.');
        }

        return 'data:image/png;base64,' . base64_encode($this->flattenPngAlpha($contents));
    }

    private function flattenPngAlpha(string $png): string
    {
        $signature = "\x89PNG\x0D\x0A\x1A\x0A";
        if (! str_starts_with($png, $signature)) {
            return $png;
        }

        $offset = 8;
        $width = 0;
        $height = 0;
        $bitDepth = 0;
        $colorType = 0;
        $idat = '';
        $chunks = [];

        while ($offset + 8 <= strlen($png)) {
            $length = unpack('N', substr($png, $offset, 4))[1];
            $type = substr($png, $offset + 4, 4);
            $data = substr($png, $offset + 8, $length);
            $offset += 12 + $length;

            if ($type === 'IHDR') {
                $width = unpack('N', substr($data, 0, 4))[1];
                $height = unpack('N', substr($data, 4, 4))[1];
                $bitDepth = ord($data[8]);
                $colorType = ord($data[9]);
            } elseif ($type === 'IDAT') {
                $idat .= $data;
            } elseif (! in_array($type, ['IEND', 'PLTE', 'tRNS'], true)) {
                $chunks[] = [$type, $data];
            }

            if ($type === 'IEND') {
                break;
            }
        }

        if ($bitDepth !== 8 || $colorType !== 6 || $width < 1 || $height < 1 || $idat === '') {
            return $png;
        }

        $raw = gzuncompress($idat);
        if ($raw === false) {
            return $png;
        }

        $sourceBpp = 4;
        $sourceStride = $width * $sourceBpp;
        $targetRows = '';
        $previous = array_fill(0, $sourceStride, 0);
        $pos = 0;

        for ($y = 0; $y < $height; $y++) {
            $filter = ord($raw[$pos]);
            $pos++;
            $scanline = array_values(unpack('C*', substr($raw, $pos, $sourceStride)));
            $pos += $sourceStride;
            $recon = [];

            for ($i = 0; $i < $sourceStride; $i++) {
                $left = $i >= $sourceBpp ? $recon[$i - $sourceBpp] : 0;
                $up = $previous[$i] ?? 0;
                $upperLeft = $i >= $sourceBpp ? ($previous[$i - $sourceBpp] ?? 0) : 0;

                $predictor = match ($filter) {
                    1 => $left,
                    2 => $up,
                    3 => intdiv($left + $up, 2),
                    4 => $this->pngPaeth($left, $up, $upperLeft),
                    default => 0,
                };

                $recon[$i] = ($scanline[$i] + $predictor) & 0xFF;
            }

            $targetRows .= "\x00";
            for ($x = 0; $x < $width; $x++) {
                $idx = $x * 4;
                $alpha = $recon[$idx + 3];

                for ($channel = 0; $channel < 3; $channel++) {
                    $value = $recon[$idx + $channel];
                    $targetRows .= chr((int) round(($value * $alpha + 255 * (255 - $alpha)) / 255));
                }
            }

            $previous = $recon;
        }

        $ihdr = pack('NNC5', $width, $height, 8, 2, 0, 0, 0);
        $result = $signature
            . $this->pngChunk('IHDR', $ihdr);

        foreach ($chunks as [$type, $data]) {
            $result .= $this->pngChunk($type, $data);
        }

        return $result
            . $this->pngChunk('IDAT', gzcompress($targetRows))
            . $this->pngChunk('IEND', '');
    }

    private function pngChunk(string $type, string $data): string
    {
        return pack('N', strlen($data))
            . $type
            . $data
            . pack('N', hexdec(hash('crc32b', $type . $data)));
    }

    private function pngPaeth(int $left, int $up, int $upperLeft): int
    {
        $p = $left + $up - $upperLeft;
        $pa = abs($p - $left);
        $pb = abs($p - $up);
        $pc = abs($p - $upperLeft);

        if ($pa <= $pb && $pa <= $pc) {
            return $left;
        }

        return $pb <= $pc ? $up : $upperLeft;
    }
}
