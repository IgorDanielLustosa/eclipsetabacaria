<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="robots" content="noindex, nofollow">
    <title>Auditoria — ECLIPSE</title>
    <style nonce="{{ request()->attributes->get('csp_nonce') }}">
        body { font: 11px/1.4 system-ui, sans-serif; color: #111; margin: 24px; }
        h1 { font-size: 16px; margin: 0 0 4px; }
        p { margin: 0 0 12px; color: #555; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border: 1px solid #ccc; padding: 4px 6px; text-align: left; vertical-align: top; }
        th { background: #f2f2f2; }
        @media print { body { margin: 0; } }
    </style>
</head>
<body>
    <h1>Relatório de auditoria — ECLIPSE</h1>
    <p>Gerado em {{ now()->format('d/m/Y H:i') }} · {{ count($rows) }} registros · Use "Imprimir &gt; Salvar como PDF" no navegador.</p>
    <table>
        <thead><tr>@foreach ($header as $h)<th>{{ $h }}</th>@endforeach</tr></thead>
        <tbody>
        @foreach ($rows as $row)
            <tr>@foreach ($row as $v)<td>{{ $v }}</td>@endforeach</tr>
        @endforeach
        </tbody>
    </table>
</body>
</html>
