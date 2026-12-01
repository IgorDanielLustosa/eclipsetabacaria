{{-- Template único dos e-mails da ECLIPSE (tabelas + CSS inline para compatibilidade com Gmail/Outlook). --}}
@php
    $gold = '#d4a24c';
    $ink = '#0b0a08';
    $logo = rtrim(config('app.url'), '/').'/images/eclipse-emblem-email.png';
@endphp
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="dark light">
    <title>{{ $title }}</title>
</head>
<body style="margin:0;padding:0;background:{{ $ink }};font-family:Arial,Helvetica,sans-serif;color:#e8dcc0;">
@if (!empty($preheader))
    <div style="display:none;max-height:0;overflow:hidden;opacity:0;">{{ $preheader }}</div>
@endif
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:{{ $ink }};padding:24px 12px;">
    <tr>
        <td align="center">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#15130f;border:1px solid #3a2f1c;border-radius:16px;">
                <tr>
                    <td align="center" style="padding:32px 24px 8px;">
                        <img src="{{ $logo }}" width="72" height="72" alt="ECLIPSE" style="display:block;border-radius:50%;border:0;">
                        <p style="margin:14px 0 0;font-family:Georgia,'Times New Roman',serif;font-size:22px;letter-spacing:6px;color:{{ $gold }};">ECLIPSE</p>
                        <p style="margin:4px 0 0;font-size:10px;letter-spacing:3px;color:#9c8f74;text-transform:uppercase;">Tabacaria e Acessórios</p>
                    </td>
                </tr>
                <tr>
                    <td style="padding:8px 32px 0;">
                        <div style="height:1px;background:linear-gradient(90deg,transparent,{{ $gold }},transparent);background-color:#3a2f1c;"></div>
                    </td>
                </tr>
                <tr>
                    <td style="padding:24px 32px 8px;">
                        <h1 style="margin:0 0 16px;font-family:Georgia,'Times New Roman',serif;font-size:20px;font-weight:normal;color:#f3dfae;">{{ $title }}</h1>
                        @foreach ($lines as $line)
                            <p style="margin:0 0 12px;font-size:15px;line-height:1.6;color:#e8dcc0;">{{ $line }}</p>
                        @endforeach

                        @if (!empty($items))
                            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:8px 0 16px;border-top:1px solid #3a2f1c;">
                                @foreach ($items as [$label, $value])
                                    <tr>
                                        <td style="padding:8px 0;border-bottom:1px solid #2a2318;font-size:14px;color:#cbbd9c;">{{ $label }}</td>
                                        <td align="right" style="padding:8px 0;border-bottom:1px solid #2a2318;font-size:14px;color:#f3dfae;white-space:nowrap;">{{ $value }}</td>
                                    </tr>
                                @endforeach
                            </table>
                        @endif

                        @if (!empty($quote))
                            <div style="margin:8px 0 16px;padding:12px 16px;border-left:2px solid {{ $gold }};background:#1d1913;font-size:14px;line-height:1.6;color:#e8dcc0;white-space:pre-line;">{{ $quote }}</div>
                        @endif

                        @if (!empty($actionUrl))
                            <table role="presentation" cellpadding="0" cellspacing="0" style="margin:20px 0;">
                                <tr>
                                    <td style="border-radius:999px;background:{{ $gold }};">
                                        <a href="{{ $actionUrl }}" style="display:inline-block;padding:12px 28px;font-size:13px;font-weight:bold;letter-spacing:2px;text-transform:uppercase;color:{{ $ink }};text-decoration:none;">{{ $actionText }}</a>
                                    </td>
                                </tr>
                            </table>
                            <p style="margin:0 0 12px;font-size:12px;line-height:1.5;color:#8c8068;">Se o botão não funcionar, copie e cole no navegador:<br><span style="color:#bfa36a;word-break:break-all;">{{ $actionUrl }}</span></p>
                        @endif

                        @foreach ($outro ?? [] as $line)
                            <p style="margin:0 0 12px;font-size:13px;line-height:1.6;color:#9c8f74;">{{ $line }}</p>
                        @endforeach
                    </td>
                </tr>
                <tr>
                    <td style="padding:16px 32px 28px;border-top:1px solid #2a2318;">
                        <p style="margin:0;font-size:11px;line-height:1.6;color:#7a6f5a;text-align:center;">
                            ECLIPSE Tabacaria e Acessórios · Cidade Ocidental – GO<br>
                            Venda exclusiva para maiores de 18 anos. Este é um e-mail automático; não responda.
                        </p>
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
