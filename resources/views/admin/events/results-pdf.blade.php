<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Resultados del Sorteo — {{ $event->name }}</title>
    <style>
        @page {
            size: A4;
            margin: 14mm;
        }
        * {
            box-sizing: border-box;
        }
        body {
            margin: 0;
            font-family: 'Segoe UI', system-ui, -apple-system, sans-serif;
            background: #f5f2eb;
            color: #101A18;
        }
        .toolbar {
            max-width: 820px;
            margin: 16px auto 0;
            padding: 12px 16px;
            background: #123D32;
            color: #ffffff;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
        }
        .toolbar button,
        .toolbar a {
            padding: 8px 16px;
            border-radius: 10px;
            font-size: 13px;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
            border: 1px solid #D4AF37;
        }
        .btn-print {
            background: #D4AF37;
            color: #101A18;
        }
        .btn-back {
            background: #101A18;
            color: #D4AF37;
        }
        .sheet {
            max-width: 820px;
            margin: 16px auto 32px;
            background: #ffffff;
            border: 3px solid #123D32;
            border-radius: 18px;
            overflow: hidden;
            box-shadow: 0 12px 32px rgba(16, 26, 24, 0.12);
        }
        .header {
            background: linear-gradient(135deg, #123D32 0%, #0B261F 65%, #8E1A29 100%);
            color: #ffffff;
            padding: 24px 28px;
            border-bottom: 4px solid #D4AF37;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
        }
        .header-badge {
            display: inline-block;
            font-size: 10px;
            font-weight: 800;
            letter-spacing: 0.16em;
            text-transform: uppercase;
            color: #F3D36B;
            margin-bottom: 6px;
        }
        .header h1 {
            margin: 0;
            font-size: 24px;
            font-weight: 800;
            line-height: 1.2;
        }
        .header p {
            margin: 6px 0 0;
            font-size: 13px;
            color: rgba(255, 255, 255, 0.85);
        }
        .header-crest {
            width: 60px;
            height: 60px;
            border-radius: 16px;
            background: rgba(212, 175, 55, 0.15);
            border: 2px solid #D4AF37;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 30px;
            flex-shrink: 0;
        }
        .meta-bar {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 12px;
            padding: 14px 28px;
            background: #FAF6EC;
            border-bottom: 1px solid #E5DCC5;
            font-size: 12px;
        }
        .meta-item strong {
            display: block;
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: #8E1A29;
            margin-bottom: 2px;
        }
        .content {
            padding: 20px 28px 26px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 12.5px;
        }
        thead th {
            background: #123D32;
            color: #F3D36B;
            text-align: left;
            padding: 10px 12px;
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 0.06em;
        }
        tbody tr:nth-child(even) {
            background: #F9FBF9;
        }
        tbody td {
            padding: 9px 12px;
            border-bottom: 1px solid #E5EAE7;
        }
        .num {
            width: 36px;
            font-weight: 700;
            color: #123D32;
        }
        .giver {
            font-weight: 700;
            color: #101A18;
        }
        .arrow {
            text-align: center;
            color: #A82032;
            font-weight: 800;
            width: 32px;
        }
        .receiver {
            font-weight: 800;
            color: #8E1A29;
        }
        .dni {
            font-family: ui-monospace, monospace;
            font-size: 11px;
            color: #556660;
        }
        .footer {
            padding: 14px 28px;
            background: #FAF6EC;
            border-top: 1px solid #E5DCC5;
            display: flex;
            justify-content: space-between;
            font-size: 10.5px;
            color: #556660;
        }
        @media print {
            body {
                background: #ffffff;
            }
            .toolbar {
                display: none !important;
            }
            .sheet {
                margin: 0;
                box-shadow: none;
                border-radius: 0;
            }
        }
    </style>
</head>
<body>
    <div class="toolbar">
        <span style="font-size: 13px; font-weight: 600;">📄 Vista lista para guardar o compartir como PDF</span>
        <div style="display: flex; gap: 8px;">
            <a href="{{ route('admin.events.results', $event) }}" class="btn-back">← Volver</a>
            <button type="button" onclick="window.print()" class="btn-print">🖨️ Guardar PDF / Imprimir</button>
        </div>
    </div>

    <div class="sheet">
        <div class="header">
            <div>
                <span class="header-badge">🎄 {{ $family->name }} • Lista Oficial del Intercambio</span>
                <h1>{{ $event->name }}</h1>
                <p>Sorteo Versión #{{ $activeDraw->version_number }} • {{ $activeDraw->participants_count }} participantes confirmados</p>
            </div>
            <div class="header-crest">🎁</div>
        </div>

        <div class="meta-bar">
            <div class="meta-item">
                <strong>Fecha de Celebración</strong>
                <span>{{ $event->celebration_date?->format('d/m/Y H:i') ?? 'Por definir' }}</span>
            </div>
            <div class="meta-item">
                <strong>Presupuesto Sugerido</strong>
                <span>S/ {{ number_format((float) $event->min_budget, 2) }} — S/ {{ number_format((float) $event->max_budget, 2) }}</span>
            </div>
            <div class="meta-item">
                <strong>Emitido el</strong>
                <span>{{ now()->format('d/m/Y H:i') }}</span>
            </div>
        </div>

        <div class="content">
            <table>
                <thead>
                    <tr>
                        <th class="num">N°</th>
                        <th>Quien Regala</th>
                        <th class="arrow"></th>
                        <th>Le Toca Regalar a (Amigo Secreto)</th>
                        <th>Estado</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($activeDraw->assignments as $idx => $assignment)
                        <tr>
                            <td class="num">{{ $idx + 1 }}</td>
                            <td>
                                <div class="giver">{{ $assignment->giverMember?->full_name }}</div>
                                @if ($assignment->giverMember?->dni)
                                    <div class="dni">DNI: {{ $assignment->giverMember->dni }}</div>
                                @endif
                            </td>
                            <td class="arrow">🎁 →</td>
                            <td>
                                <div class="receiver">{{ $assignment->receiverMember?->full_name }}</div>
                                @if ($assignment->receiverMember?->dni)
                                    <div class="dni">DNI: {{ $assignment->receiverMember->dni }}</div>
                                @endif
                            </td>
                            <td>{{ $assignment->is_revealed ? '✅ Revelado' : '⏳ Pendiente' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="footer">
            <span>© {{ date('Y') }} {{ $family->name }}</span>
            <span>Verificación SHA-256: {{ substr((string) $activeDraw->verification_hash, 0, 20) }}...</span>
        </div>
    </div>

    <script>
        window.addEventListener('load', () => {
            setTimeout(() => window.print(), 350);
        });
    </script>
</body>
</html>
