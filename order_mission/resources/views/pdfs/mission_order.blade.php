<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Ordre de Mission - {{ $mission->mission_number ?? '' }}</title>
    <style>
        @page {
            size: 215.9mm 279.4mm;
            margin: 0;
        }
        * { margin: 0; padding: 0; box-sizing: border-box; }
        html, body {
            width: 215.9mm;
            height: 279.4mm;
            margin: 0;
            padding: 0;
            background: #fff;
            font-family: Arial, "DejaVu Sans", sans-serif;
            color: #000;
        }
        .page {
            position: relative;
            width: 215.9mm;
            height: 279.4mm;
            overflow: hidden;
            page-break-after: avoid;
        }
        table { border-collapse: collapse; }
        td { border: none; }
        .dv {
            color: #1d00ff;
            font-style: italic;
            font-weight: bold;
            font-size: 8.5pt;
            line-height: 10pt;
        }
        .barcode-wrap {
            display: inline-block;
            background: #fff;
            padding: 2mm 6mm;
            margin-left: 0;
        }
        .barcode-img {
            width: 55mm;
            height: auto;
            display: block;
        }
        .barcode-row {
            margin-left: 0mm;
            margin-top: 0.5mm;
        }
        .number-block {
            margin-left: 0;
            padding-left: 0;
        }
        .mission-number-line {
            margin-left: 0;
            padding-left: 0;
        }
    </style>
</head>
<body>
@php
    $logoPath = public_path('images/commune-logo.png');
    if (!file_exists($logoPath)) {
        $altPath = base_path('../Capture d\'écran 2026-05-14 105652.png');
        if (file_exists($altPath)) $logoPath = $altPath;
    }
    $logoBase64 = '';
    if (file_exists($logoPath)) {
        $logoBase64 = 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath));
    }

    $fullName = $mission->full_name ?? optional($mission->employee)->full_name ?? '';
    $grade = $mission->grade ?? optional($mission->employee)->grade ?? '';
    $affectation = $mission->affectation ?? optional($mission->employee)->affectation ?? '';
    $destination = $mission->destination ?? '';
    $missionObject = $mission->mission_object ?? '';
    $transport = $mission->vehicle
        ? ($mission->vehicle->matricule ?? '')
        : ($mission->transport_method ?? $mission->transport_details ?? '');

    $docDate = '';
    if (!empty($mission->document_date)) {
        try {
            $docDate = is_string($mission->document_date)
                ? \Carbon\Carbon::parse($mission->document_date)->format('d/m/Y')
                : $mission->document_date->format('d/m/Y');
        } catch (\Throwable $e) {
            $docDate = (string) $mission->document_date;
        }
    }
@endphp
<div class="page">

{{-- HEADER TABLE --}}
<table style="width: 210mm; margin-left: 3mm; margin-top: 2mm;">
    <tr>
        <td style="width: 75mm; text-align: center; vertical-align: middle; font-family: Arial, 'DejaVu Sans', sans-serif; font-size: 8.5pt; font-weight: normal; line-height: 11pt; padding: 0;">
            <b>ROYAUME DU MAROC</b><br>
            <b>MINISTERE DE L'INTERIEUR</b><br>
            <b>PROVINCE DE TAZA</b><br>
            <b>COMMUNE DE TAZA</b>
        </td>
        <td style="width: 60mm; text-align: center; vertical-align: middle; padding: 2mm 0 0 0;">
            @if($logoBase64)
                <img src="{{ $logoBase64 }}" width="58" height="55">
            @else
                <div style="width: 21mm; height: 20mm; border: 1px solid #999; margin: 0 auto;">&nbsp;</div>
            @endif
        </td>
        <td style="width: 75mm; text-align: center; vertical-align: middle; font-family: 'DejaVu Sans', Arial, sans-serif; font-size: 11.5pt; font-weight: normal; line-height: 13pt; direction: rtl; padding: 0;">
            <b>المملكة المغربية</b><br>
            <b>وزارة الـداخليــــــــــــــــــــة</b><br>
            <b>عمالـــــة إقليـــم تــــازة</b><br>
            <b>جماعة تازة</b>
        </td>
    </tr>
</table>

{{-- HORIZONTAL LINE under header --}}
<div style="margin: 1mm 5mm 0 5mm; border-top: 1px solid #000;"></div>

{{-- N° / BARCODE ROW + QR ZONE --}}
<table style="width: 205mm; margin-left: 5mm; margin-top: 1mm;">
    <tr>
        <td style="width: 140mm; font-size: 8pt; font-style: italic; padding: 1mm 0; vertical-align: top;">
            <div class="number-block">
                <div class="mission-number-line">
                    N&deg; <span style="font-size: 10pt; font-style: normal; font-weight: normal;">{{ $mission->mission_number ?? '' }}</span> /OM/SRH.
                </div>
                @if(!empty($barcodeBase64))
                    <div class="barcode-row">
                        <div class="barcode-wrap">
                            <img class="barcode-img" src="{{ $barcodeBase64 }}" alt="Barcode">
                        </div>
                    </div>
                @endif
            </div>
        </td>
        <td style="width: 65mm; text-align: right; vertical-align: top; padding: 0;">
            @if(!empty($qrCodeBase64))
                <img src="{{ $qrCodeBase64 }}" style="width: 20mm; height: 20mm;">
            @else
                <div style="display: inline-block; width: 22mm; height: 22mm;"></div>
            @endif
        </td>
    </tr>
</table>

{{-- TITLE --}}
<div style="text-align: center; margin-top: 8mm;">
    <span style="font-size: 16pt; font-weight: bold; font-style: italic; text-decoration: underline;">ORDRE DE MISSION</span>
</div>

<div style="height: 8mm;"></div>

{{-- FIELDS TABLE --}}
<table style="width: 200mm; margin-left: 7mm;">
    <tr>
        <td style="width: 42mm; font-weight: bold; font-size: 8.5pt; padding: 1.2mm 0; line-height: 1.4; white-space: nowrap;">IL EST PRESCRIT A M&nbsp;:</td>
        <td style="width: 158mm; padding: 1.2mm 0; line-height: 1.4;"><span class="dv">{{ $fullName }}</span></td>
    </tr>
    <tr>
        <td style="width: 42mm; font-weight: bold; font-size: 8.5pt; padding: 1.2mm 0; line-height: 1.4; white-space: nowrap;">GRADE&nbsp;:</td>
        <td style="width: 158mm; padding: 1.2mm 0; line-height: 1.4;"><span class="dv">{{ $grade }}</span></td>
    </tr>
    <tr>
        <td style="width: 42mm; font-weight: bold; font-size: 8.5pt; padding: 1.2mm 0; line-height: 1.4; white-space: nowrap;">AFFECTATION&nbsp;:</td>
        <td style="width: 158mm; padding: 1.2mm 0; line-height: 1.4;"><span class="dv">{{ $affectation }}</span></td>
    </tr>
    <tr>
        <td style="width: 42mm; font-weight: bold; font-size: 8.5pt; padding: 1.2mm 0; line-height: 1.4; white-space: nowrap;">DE SE RENDRE A&nbsp;:</td>
        <td style="width: 158mm; padding: 1.2mm 0; line-height: 1.4;"><span class="dv">{{ $destination }}</span></td>
    </tr>
    <tr>
        <td style="width: 42mm; font-weight: bold; font-size: 8.5pt; padding: 1.2mm 0; line-height: 1.4; white-space: nowrap;">MOYEN DE TRANSPORT&nbsp;:</td>
        <td style="width: 158mm; padding: 1.2mm 0; line-height: 1.4;"><span class="dv">{{ $transport }}</span></td>
    </tr>
    <tr>
        <td style="width: 42mm; font-weight: bold; font-size: 8.5pt; padding: 1.2mm 0; line-height: 1.4; white-space: nowrap; vertical-align: top;">OBJET DE LA MISSION&nbsp;:</td>
        <td style="width: 158mm; padding: 1.2mm 0; line-height: 1.4;"><span class="dv" style="font-size: 8pt;">{{ $missionObject }}</span></td>
    </tr>
</table>

{{-- SIGNATURE BLOCK --}}
<div style="height: 4mm;"></div>
<table style="width: 205mm; margin-left: 5mm;">
    <tr>
        <td style="width: 120mm; border: none;">&nbsp;</td>
        <td style="width: 85mm; font-size: 8.5pt; line-height: 12pt; border: none; padding: 0;">
            TAZA LE&nbsp;: <span class="dv">{{ $docDate }}</span><br>
            &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;LE PRESIDENT DU CONSEIL<br>
            &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;COMMUNAL DE TAZA
        </td>
    </tr>
</table>

{{-- EMPTY SPACE before separator --}}
<div style="height: 8mm;"></div>
<div style="height: 8mm;"></div>
<div style="height: 8mm;"></div>

{{-- DASHED SEPARATOR --}}
<div style="text-align: center; margin: 0 5mm; font-size: 8pt; letter-spacing: 0;">--------------------------------------------------------------------------------------------------------------------------------------</div>

{{-- spacer --}}
<div style="height: 2mm;"></div>

{{-- VISA / STAMP SECTION --}}
<table style="width: 142mm; margin-left: 35mm; border: none;">
    {{-- Row 1: VU AU DEPART --}}
    <tr>
        <td style="width: 72mm; border: none; padding: 3mm 2mm; font-size: 9pt; vertical-align: middle;">
            <div style="text-align: center; margin-bottom: 1mm;">VU AU DEPART DE TAZA</div>
            <div>LE&nbsp;:&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&agrave;&nbsp;:</div>
        </td>
        <td style="width: 62mm; border: none; padding: 0; vertical-align: top;">
            <table style="width: 62mm; border-collapse: collapse;"><tr><td style="width: 62mm; height: 30mm; border: 1px solid #000; text-align: center; vertical-align: middle; font-size: 7pt;">&nbsp;</td></tr></table>
        </td>
    </tr>
    {{-- Spacer --}}
    <tr><td colspan="2" style="height: 3mm; border: none; font-size: 1pt;">&nbsp;</td></tr>
    {{-- Row 2: VU A L'ARRIVEE --}}
    <tr>
        <td style="width: 72mm; border: none; padding: 3mm 2mm; font-size: 9pt; vertical-align: middle;">
            <div style="text-align: center; margin-bottom: 1mm;">VU A L'ARRIVEE A <span class="dv">{{ strtoupper($destination) }}</span></div>
            <div>LE&nbsp;:&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&agrave;&nbsp;:</div>
        </td>
        <td style="width: 62mm; border: none; padding: 0; vertical-align: top;">
            <table style="width: 62mm; border-collapse: collapse;"><tr><td style="width: 62mm; height: 30mm; border: 1px solid #000; text-align: center; vertical-align: middle; font-size: 7.5pt;">Cachet de l'&eacute;tablissement d'accueil</td></tr></table>
        </td>
    </tr>
    {{-- Spacer --}}
    <tr><td colspan="2" style="height: 3mm; border: none; font-size: 1pt;">&nbsp;</td></tr>
    {{-- Row 3: VU AU RETOUR --}}
    <tr>
        <td style="width: 72mm; border: none; padding: 3mm 2mm; font-size: 9pt; vertical-align: middle;">
            <div style="text-align: center; margin-bottom: 1mm;">VU AU RETOUR A TAZA</div>
            <div>LE&nbsp;:&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&agrave;&nbsp;:</div>
        </td>
        <td style="width: 62mm; border: none; padding: 0; vertical-align: top;">
            <table style="width: 62mm; border-collapse: collapse;"><tr><td style="width: 62mm; height: 30mm; border: 1px solid #000; text-align: center; vertical-align: middle; font-size: 7pt;">&nbsp;</td></tr></table>
        </td>
    </tr>
</table>

{{-- FOOTER --}}
<div style="margin-top: 10mm;">
    <table style="width: 206mm; margin-left: 5mm;">
        <tr>
            <td style="width: 88mm; border-top: 2px solid #70AD47; font-size: 8pt; font-weight: bold; line-height: 10pt; vertical-align: top; padding: 1mm 0 0 0;">
                Commune de Taza, Place 20 ao&ucirc;t, Taza.<br>
                E-mail : commune.u.taza@gmail.com<br>
                Site web&nbsp;: www.tazacommune.com
            </td>
            <td style="width: 30mm;">&nbsp;</td>
            <td style="width: 88mm; border-top: 2px solid #70AD47; font-family: 'Sakkal Majalla', 'DejaVu Sans', Arial, sans-serif; font-size: 9.5pt; font-weight: bold; line-height: 11pt; text-align: right; direction: rtl; vertical-align: top; padding: 1mm 0 0 0;">
                جماعـــة تــازة، العنوان: ساحة 20 غشت- تازة.<br>
                البريد الإلكتروني: commune.u.taza@gmail.com<br>
                الموقع الرسمي: www.tazacommune.com
            </td>
        </tr>
    </table>
</div>

</div>
</body>
</html>
