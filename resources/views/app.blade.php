<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title inertia>{{ $meta['title'] ?? 'ECLIPSE Tabacaria e Acessórios — Cidade Ocidental, GO' }}</title>
    <meta inertia="description" name="description" content="{{ $meta['description'] ?? 'ECLIPSE Tabacaria e Acessórios em Cidade Ocidental – Goiás. Atendimento local para maiores de 18 anos.' }}">
    @if (! empty($noindex))
        <meta name="robots" content="noindex, nofollow">
    @endif
    <meta name="theme-color" content="#0b0a08">
    <link rel="canonical" href="{{ url()->current() }}">
    <meta property="og:site_name" content="ECLIPSE Tabacaria e Acessórios">
    <meta property="og:locale" content="pt_BR">
    <meta property="og:type" content="website">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:title" content="{{ $meta['title'] ?? 'ECLIPSE Tabacaria e Acessórios' }}">
    <meta property="og:description" content="{{ $meta['description'] ?? '' }}">
    <meta property="og:image" content="{{ asset('images/eclipse-logo.jpg') }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="geo.region" content="BR-GO">
    <meta name="geo.placename" content="Cidade Ocidental">
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('favicon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Cinzel:wght@500;600;700&family=Manrope:wght@300;400;500;600&display=swap">
    <script type="application/ld+json" nonce="{{ request()->attributes->get('csp_nonce') }}">
        {!! json_encode([
            '@context' => 'https://schema.org',
            '@type' => 'Store',
            'name' => 'ECLIPSE Tabacaria e Acessórios',
            'url' => config('app.url'),
            'address' => ['@type' => 'PostalAddress', 'addressLocality' => 'Cidade Ocidental', 'addressRegion' => 'GO', 'addressCountry' => 'BR'],
            'areaServed' => ['@type' => 'City', 'name' => 'Cidade Ocidental'],
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.tsx'])
</head>
<body>
    @inertia
    <noscript>
        <p style="padding:2rem;text-align:center;color:#e8dcc0">ECLIPSE Tabacaria e Acessórios — Cidade Ocidental, GO. Ative o JavaScript para navegar no site.</p>
    </noscript>
</body>
</html>
