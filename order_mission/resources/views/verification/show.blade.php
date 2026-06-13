<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vérification de l'Ordre de Mission</title>
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: Arial, Helvetica, sans-serif;
            background: #f5f5f5;
            margin: 0;
            padding: 40px 20px;
        }
        .container {
            max-width: 600px;
            margin: 0 auto;
            background: #fff;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            padding: 30px;
        }
        h1 {
            text-align: center;
            font-size: 1.4em;
            margin-bottom: 10px;
        }
        .status {
            text-align: center;
            font-size: 1.1em;
            font-weight: bold;
            padding: 12px;
            border-radius: 6px;
            margin-bottom: 25px;
        }
        .status.valid {
            background: #e6f9ed;
            color: #1a7f37;
            border: 1px solid #b4dfc3;
        }
        .status.cancelled {
            background: #fff2f2;
            color: #cf222e;
            border: 1px solid #f0b4b4;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        tr:not(:last-child) td {
            border-bottom: 1px solid #eee;
        }
        td {
            padding: 12px 8px;
            vertical-align: top;
        }
        td:first-child {
            font-weight: bold;
            color: #333;
            width: 42%;
        }
        td:last-child {
            color: #555;
        }
        .footer {
            text-align: center;
            margin-top: 25px;
            font-size: 0.85em;
            color: #888;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>Vérification de l'Ordre de Mission</h1>

        @if(in_array($mission->status, ['valid', 'validated']))
            <div class="status valid">✅ Ce document est valide et authentifié.</div>
        @elseif($mission->status === 'in_progress')
            <div class="status" style="background:#dbeafe;color:#1d4ed8;border:1px solid #93c5fd;">⏳ Mission en cours — document authentique.</div>
        @else
            <div class="status cancelled">❌ Ce document a été annulé ou est invalide.</div>
        @endif

        <table>
            <tr>
                <td>Numéro de mission</td>
                <td>{{ $mission->mission_number }}</td>
            </tr>
            <tr>
                <td>Nom complet</td>
                <td>{{ $mission->full_name }}</td>
            </tr>
            <tr>
                <td>Grade</td>
                <td>{{ $mission->grade }}</td>
            </tr>
            <tr>
                <td>Affectation</td>
                <td>{{ $mission->affectation }}</td>
            </tr>
            <tr>
                <td>Destination</td>
                <td>{{ $mission->destination }}</td>
            </tr>
            <tr>
                <td>Moyen de transport</td>
                <td>{{ $mission->transport_method }}</td>
            </tr>
            @if($mission->transport_details)
            <tr>
                <td>Détails du transport</td>
                <td>{{ $mission->transport_details }}</td>
            </tr>
            @endif
            <tr>
                <td>Objet de la mission</td>
                <td>{{ $mission->mission_object }}</td>
            </tr>
            <tr>
                <td>Date du document</td>
                <td>{{ $mission->document_date->format('d/m/Y') }}</td>
            </tr>
        </table>

        <div style="text-align: center; margin-top: 20px;">
            <a href="{{ route('missions.verify.pdf', ['missionNumber' => str_replace('/', '-', $mission->mission_number), 'verificationToken' => $mission->verification_token]) }}"
               target="_blank"
               style="display: inline-block; background: #1d4ed8; color: #fff; padding: 12px 24px; border-radius: 6px; text-decoration: none; font-weight: bold; font-size: 0.95em;">
                📄 Télécharger le PDF
            </a>
        </div>

        <div class="footer">
            Commune de Taza — Vérification en ligne des ordres de mission
        </div>
    </div>
</body>
</html>
