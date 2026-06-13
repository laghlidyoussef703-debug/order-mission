<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Ordre de Mission - {{ $mission->mission_number }}</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        @page {
            size: A4 portrait;
            margin: 0;
        }

        body {
            font-family: Arial, Helvetica, sans-serif;
            font-size: 10pt;
            color: #000;
            background: #fff;
            width: 210mm;
            min-height: 297mm;
            padding: 10mm 12mm 8mm 12mm;
        }

        /* ─── TOP HEADER ─────────────────────────────── */
        .header {
            width: 100%;
            display: table;
            margin-bottom: 4mm;
        }

        .header-left,
        .header-center,
        .header-right {
            display: table-cell;
            vertical-align: top;
        }

        .header-left {
            width: 38%;
            text-align: left;
        }

        .header-left p {
            font-size: 7.5pt;
            line-height: 1.55;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.2px;
        }

        .header-center {
            width: 24%;
            text-align: center;
            vertical-align: middle;
            padding-top: 2mm;
        }

        .logo-placeholder {
            width: 22mm;
            height: 22mm;
            border: 1.5px solid #333;
            margin: 0 auto;
            display: block;
            text-align: center;
            line-height: 22mm;
            font-size: 6pt;
            color: #555;
            background: #f9f9f9;
        }

        .logo-placeholder img {
            width: 22mm;
            height: 22mm;
            display: block;
        }

        .header-right {
            width: 38%;
            text-align: right;
            direction: rtl;
        }

        .header-right p {
            font-size: 8pt;
            line-height: 1.7;
            font-family: Arial, Helvetica, sans-serif;
        }

        /* ─── BARCODE + QR CODE ROW ──────────────────── */
        .codes-row {
            display: table;
            width: 100%;
            margin-bottom: 3mm;
        }

        .codes-left {
            display: table-cell;
            width: 55%;
            vertical-align: bottom;
        }

        .barcode-number {
            font-size: 7pt;
            letter-spacing: 1px;
            color: #222;
            margin-bottom: 1mm;
        }

        .barcode-number span {
            font-style: italic;
            font-size: 6.5pt;
            margin-right: 2px;
        }

        .barcode-img img {
            max-height: 10mm;
            max-width: 55mm;
            display: block;
        }

        .barcode-placeholder {
            width: 55mm;
            height: 10mm;
            border: 1px solid #aaa;
            background: repeating-linear-gradient(
                90deg,
                #000 0px, #000 2px,
                #fff 2px, #fff 4px,
                #000 4px, #000 5px,
                #fff 5px, #fff 8px,
                #000 8px, #000 9px,
                #fff 9px, #fff 12px
            );
            opacity: 0.7;
        }

        .codes-right {
            display: table-cell;
            width: 45%;
            text-align: right;
            vertical-align: bottom;
        }

        .qr-img img {
            width: 18mm;
            height: 18mm;
            display: inline-block;
        }

        .qr-placeholder {
            width: 18mm;
            height: 18mm;
            border: 1.5px solid #333;
            display: inline-block;
            background: #fff;
            text-align: center;
            font-size: 5pt;
            color: #555;
            line-height: 18mm;
        }

        /* ─── DIVIDER ────────────────────────────────── */
        .divider {
            border: none;
            border-top: 1.2px solid #000;
            margin: 2mm 0;
        }

        .divider-dashed {
            border: none;
            border-top: 1px dashed #000;
            margin: 5mm 0;
        }

        /* ─── MAIN TITLE ─────────────────────────────── */
        .main-title {
            text-align: center;
            font-size: 15pt;
            font-weight: bold;
            text-decoration: underline;
            letter-spacing: 1px;
            margin: 4mm 0 6mm 0;
            text-transform: uppercase;
        }

        /* ─── MISSION FIELDS ─────────────────────────── */
        .fields-section {
            display: table;
            width: 100%;
            margin-bottom: 2mm;
        }

        .fields-column {
            display: table-cell;
            width: 68%;
            vertical-align: top;
            padding-right: 4mm;
        }

        .signature-column {
            display: table-cell;
            width: 32%;
            vertical-align: bottom;
            text-align: center;
            padding-top: 2mm;
        }

        .field-row {
            margin-bottom: 6mm;
            display: block;
        }

        .field-label {
            font-size: 9pt;
            font-weight: bold;
            font-style: italic;
            display: inline;
        }

        .field-value {
            display: inline;
            font-size: 9pt;
            font-style: normal;
            font-weight: normal;
            border-bottom: 1px dotted #000;
        }

        /* dotted line extending after the value */
        .field-dots {
            display: inline-block;
            width: 100%;
            border-bottom: 1px dotted #555;
            vertical-align: bottom;
            margin-left: 2px;
        }

        .field-line {
            width: 100%;
            border-bottom: 1px dotted #444;
            display: block;
            margin-top: 1mm;
            min-height: 5mm;
        }

        /* inline field: label + dotted trail on same line */
        .inline-field {
            display: block;
            width: 100%;
            margin-bottom: 5.5mm;
            white-space: nowrap;
            overflow: hidden;
        }

        .inline-field .lbl {
            font-size: 9pt;
            font-weight: bold;
            font-style: italic;
            display: inline;
            white-space: nowrap;
        }

        .inline-field .val {
            font-size: 9pt;
            font-style: normal;
            font-weight: normal;
            display: inline;
            padding: 0 2px;
        }

        .inline-field .trail {
            display: inline-block;
            border-bottom: 1px dotted #555;
            width: 40%;
            vertical-align: bottom;
            margin-left: 1px;
        }

        /* Tall dotted field for multi-word values */
        .block-field {
            margin-bottom: 5.5mm;
        }

        .block-field .lbl {
            font-size: 9pt;
            font-weight: bold;
            font-style: italic;
        }

        .block-field .val-line {
            border-bottom: 1px dotted #555;
            display: block;
            min-height: 5mm;
            margin-top: 0.5mm;
            font-size: 9pt;
            padding-bottom: 1px;
        }

        /* ─── SIGNATURE BLOCK ────────────────────────── */
        .sig-block {
            font-size: 8.5pt;
            line-height: 1.6;
            text-align: center;
        }

        .sig-block .date-line {
            margin-bottom: 1mm;
        }

        .sig-block .date-label {
            font-weight: bold;
        }

        .sig-block .sig-title {
            font-weight: bold;
            font-size: 8pt;
            line-height: 1.5;
        }

        .sig-stamp-area {
            width: 100%;
            height: 18mm;
            border: 1px dotted #bbb;
            margin-top: 2mm;
            background: #fafafa;
        }

        /* ─── LOWER VU SECTION ───────────────────────── */
        .vu-section {
            display: table;
            width: 100%;
            margin-top: 1mm;
        }

        .vu-left {
            display: table-cell;
            width: 65%;
            vertical-align: top;
            padding-right: 4mm;
        }

        .vu-right {
            display: table-cell;
            width: 35%;
            vertical-align: top;
            text-align: center;
        }

        .vu-block {
            margin-bottom: 7mm;
        }

        .vu-block .vu-label {
            font-size: 9pt;
            font-weight: bold;
            display: block;
            margin-bottom: 1mm;
        }

        .vu-block .vu-date {
            font-size: 9pt;
            font-weight: bold;
            display: block;
            margin-bottom: 10mm; /* space for manual fill */
        }

        .vu-block .vu-stamp {
            width: 90%;
            height: 16mm;
            border: 1px dotted #bbb;
            background: #fafafa;
        }

        /* ─── FOOTER ──────────────────────────────────── */
        .footer {
            position: fixed;
            bottom: 8mm;
            left: 12mm;
            right: 12mm;
            border-top: 1px solid #000;
            padding-top: 2mm;
            display: table;
            width: calc(210mm - 24mm);
        }

        .footer-left {
            display: table-cell;
            width: 50%;
            vertical-align: top;
            font-size: 7pt;
            line-height: 1.6;
            color: #222;
        }

        .footer-right {
            display: table-cell;
            width: 50%;
            vertical-align: top;
            font-size: 7pt;
            line-height: 1.6;
            text-align: right;
            direction: rtl;
            color: #222;
            font-family: Arial, Helvetica, sans-serif;
        }

        /* ─── MAIN CONTENT WRAPPER (above footer) ────── */
        .main-content {
            margin-bottom: 22mm; /* leave room for fixed footer */
        }
    </style>
</head>
<body>

<div class="main-content">

    {{-- ═══════════════════════════════════════ --}}
    {{-- HEADER                                  --}}
    {{-- ═══════════════════════════════════════ --}}
    <div class="header">

        {{-- Left: French titles --}}
        <div class="header-left">
            <p>Royaume du Maroc</p>
            <p>Ministère de l'Intérieur</p>
            <p>Province de Taza</p>
            <p>Commune de Taza</p>
        </div>

        {{-- Center: Logo --}}
        <div class="header-center">
            <div class="logo-placeholder">
                {{-- Replace with real logo if available --}}
                {{-- <img src="{{ public_path('images/logo-commune.png') }}" alt="Logo"> --}}
                Logo
            </div>
        </div>

        {{-- Right: Arabic titles --}}
        <div class="header-right">
            <p>المملكة المغربية</p>
            <p>وزارة الداخلية</p>
            <p>عمالة إقليم تازة</p>
            <p>جماعة تازة</p>
        </div>

    </div>{{-- /.header --}}

    {{-- ═══════════════════════════════════════ --}}
    {{-- BARCODE + QR CODE ROW                  --}}
    {{-- ═══════════════════════════════════════ --}}
    <div class="codes-row">

        <div class="codes-left">
            <div class="barcode-number">
                <span>N°</span>{{ $mission->mission_number }}&nbsp;&nbsp;/OM/SRH.
            </div>
            <div class="barcode-img">
                @if(isset($barcodePath))
                    <img src="{{ $barcodePath }}" alt="Barcode {{ $mission->mission_number }}">
                @else
                    <div class="barcode-placeholder"></div>
                @endif
            </div>
        </div>

        <div class="codes-right">
            <div class="qr-img">
                @if(isset($qrPath))
                    <img src="{{ $qrPath }}" alt="QR Code">
                @else
                    <div class="qr-placeholder">QR</div>
                @endif
            </div>
        </div>

    </div>{{-- /.codes-row --}}

    <hr class="divider">

    {{-- ═══════════════════════════════════════ --}}
    {{-- MAIN TITLE                              --}}
    {{-- ═══════════════════════════════════════ --}}
    <div class="main-title">Ordre de Mission</div>

    {{-- ═══════════════════════════════════════ --}}
    {{-- FIELDS + RIGHT SIGNATURE               --}}
    {{-- ═══════════════════════════════════════ --}}
    <div class="fields-section">

        {{-- Left: form fields --}}
        <div class="fields-column">

            {{-- IL EST PRESCRIT A M --}}
            <div class="block-field">
                <span class="lbl"><em>IL EST PRESCRIT A M :</em></span>
                <span class="val-line">{{ $mission->full_name }}</span>
            </div>

            {{-- GRADE --}}
            <div class="block-field">
                <span class="lbl"><em>GRADE :</em></span>
                <span class="val-line">{{ $mission->grade }}</span>
            </div>

            {{-- AFFECTATION --}}
            <div class="block-field">
                <span class="lbl"><em>AFFECTATION :</em></span>
                <span class="val-line">{{ $mission->affectation }}</span>
            </div>

            {{-- DE SE RENDRE A --}}
            <div class="block-field">
                <span class="lbl"><em>DE SE RENDRE A :</em></span>
                <span class="val-line">{{ $mission->destination }}</span>
            </div>

            {{-- MOYEN DE TRANSPORT --}}
            <div class="block-field">
                <span class="lbl"><em>MOYEN DE TRANSPORT :</em></span>
                <span class="val-line">{{ $mission->transport_method }}</span>
            </div>

            {{-- OBJET DE LA MISSION --}}
            <div class="block-field">
                <span class="lbl"><em>OBJET DE LA MISSION :</em></span>
                <span class="val-line">{{ $mission->mission_object }}</span>
            </div>

        </div>{{-- /.fields-column --}}

        {{-- Right: signature --}}
        <div class="signature-column">
            <div class="sig-block">
                <div class="date-line">
                    <span class="date-label">TAZA LE :</span>
                    {{ $mission->document_date->format('d/m/Y') }}
                </div>
                <div class="sig-title">
                    LE PRÉSIDENT DU CONSEIL<br>
                    COMMUNAL DE TAZA
                </div>
                <div class="sig-stamp-area"></div>
            </div>
        </div>{{-- /.signature-column --}}

    </div>{{-- /.fields-section --}}

    {{-- ═══════════════════════════════════════ --}}
    {{-- DASHED SEPARATOR                        --}}
    {{-- ═══════════════════════════════════════ --}}
    <hr class="divider-dashed">

    {{-- ═══════════════════════════════════════ --}}
    {{-- VU DEPART / RETOUR + BOTTOM SIGNATURE  --}}
    {{-- ═══════════════════════════════════════ --}}
    <div class="vu-section">

        <div class="vu-left">

            {{-- VU AU DEPART --}}
            <div class="vu-block">
                <span class="vu-label">VU AU DÉPART DE TAZA</span>
                <span class="vu-date">LE :</span>
                {{-- intentionally left blank for manual completion --}}
                <div class="vu-stamp"></div>
            </div>

            {{-- VU AU RETOUR --}}
            <div class="vu-block">
                <span class="vu-label">VU AU RETOUR À TAZA</span>
                <span class="vu-date">LE :</span>
                {{-- intentionally left blank for manual completion --}}
                <div class="vu-stamp"></div>
            </div>

        </div>{{-- /.vu-left --}}

        <div class="vu-right">
            <div class="sig-block">
                <div class="date-line">
                    <span class="date-label">TAZA LE :</span>
                    {{ $mission->document_date->format('d/m/Y') }}
                </div>
                <div class="sig-title">
                    LE PRÉSIDENT DU CONSEIL<br>
                    COMMUNAL DE TAZA
                </div>
                <div class="sig-stamp-area"></div>
            </div>
        </div>{{-- /.vu-right --}}

    </div>{{-- /.vu-section --}}

</div>{{-- /.main-content --}}

{{-- ═══════════════════════════════════════════ --}}
{{-- FOOTER (fixed at bottom)                    --}}
{{-- ═══════════════════════════════════════════ --}}
<div class="footer">

    <div class="footer-left">
        Commune de Taza, Place 20 août, Taza.<br>
        E-mail : commune.u.taza@gmail.com<br>
        Site web : www.tazacommune.com
    </div>

    <div class="footer-right">
        جماعة تازة، ساحة 20 شعبان، تازة<br>
        البريد الإلكتروني : commune.u.taza@gmail.com<br>
        الموقع الرسمي : www.tazacommune.com
    </div>

</div>{{-- /.footer --}}

</body>
</html>
