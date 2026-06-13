<?php

namespace App\Http\Controllers;

use App\Models\Mission;
use Illuminate\Http\Request;
use Picqer\Barcode\BarcodeGeneratorPNG;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Writer;

class VerificationController extends Controller
{
    /**
     * Verify a mission using its number and verification token (API).
     */
    public function verify(string $missionNumber, string $verificationToken)
    {
        $normalizedMissionNumber = str_replace('-', '/', $missionNumber);

        $mission = Mission::where('mission_number', $normalizedMissionNumber)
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
                'full_name' => $mission->full_name,
                'grade' => $mission->grade,
                'affectation' => $mission->affectation,
                'destination' => $mission->destination,
                'transport_method' => $mission->transport_method,
                'mission_object' => $mission->mission_object,
                'document_date' => $mission->document_date->format('Y-m-d'),
                'status' => $mission->status,
            ],
        ]);
    }

    /**
     * Display a public verification page for a mission (web).
     */
    public function verifyPage(string $missionNumber, string $verificationToken)
    {
        $normalizedMissionNumber = str_replace('-', '/', $missionNumber);

        $mission = Mission::where('mission_number', $normalizedMissionNumber)
            ->where('verification_token', $verificationToken)
            ->first();

        if (! $mission) {
            return view('verification.invalid');
        }

        return view('verification.show', compact('mission'));
    }

    /**
     * Generate and return the PDF for a verified mission (public, no login required).
     */
    public function verifyPdf(string $missionNumber, string $verificationToken)
    {
        $normalizedMissionNumber = str_replace('-', '/', $missionNumber);

        $mission = Mission::where('mission_number', $normalizedMissionNumber)
            ->where('verification_token', $verificationToken)
            ->first();

        if (! $mission) {
            abort(404, 'Document invalide.');
        }

        $mission->load(['employee', 'vehicle', 'driver', 'user']);

        $missionNumberWithHyphens = str_replace('/', '-', $mission->mission_number);

        // Barcode
        $barcodeValue = (string) $mission->mission_number;
        $barcodePng = $this->makeQuietZoneBarcodePng($barcodeValue);

        \Log::info('PDF_BARCODE_FINAL', [
            'mission_id' => $mission->id,
            'visible_number' => $mission->mission_number,
            'barcode_input' => $barcodeValue,
            'barcode_type' => 'CODE_128_PNG_WITH_QUIET_ZONE',
        ]);
        $barcodeBase64 = 'data:image/png;base64,' . base64_encode($barcodePng);

        // QR code
        $verifyUrl = rtrim(config('app.url'), '/') . '/verify/' . $missionNumberWithHyphens . '/' . $mission->verification_token;
        $qrRenderer = new ImageRenderer(
            new RendererStyle(150),
            new SvgImageBackEnd()
        );
        $qrWriter = new Writer($qrRenderer);
        $qrSvg = $qrWriter->writeString($verifyUrl);
        $qrCodeBase64 = 'data:image/svg+xml;base64,' . base64_encode($qrSvg);

        $chauffeurMissionNumber = null;
        if ($mission->group_reference) {
            $chauffeurMission = Mission::where('group_reference', $mission->group_reference)
                ->where('id', '!=', $mission->id)
                ->whereNotNull('driver_id')
                ->whereColumn('employee_id', 'driver_id')
                ->first();
            $chauffeurMissionNumber = $chauffeurMission?->mission_number;
        }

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

        return response($mpdf->Output('', 'S'), 200)
            ->header('Content-Type', 'application/pdf')
            ->header('Content-Disposition', 'inline; filename="ordre-de-mission-' . $missionNumberWithHyphens . '.pdf"');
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
}
