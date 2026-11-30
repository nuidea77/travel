<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $seo->fullTitle() }}</title>
    <meta name="description" content="{{ $seo->description }}" data-ssr>
    <meta name="robots" content="{{ $seo->index ? 'index, follow, max-image-preview:large' : 'noindex, nofollow' }}">
    @if ($seo->index)
    <link rel="canonical" href="{{ $seo->canonical }}" data-ssr>
    @endif
    <meta name="theme-color" content="#14436b">

    <meta property="og:site_name" content="{{ $seo->siteName() }}">
    <meta property="og:type" content="{{ $seo->ogType }}">
    <meta property="og:title" content="{{ $seo->title ?: $seo->siteName() }}">
    <meta property="og:description" content="{{ $seo->description }}">
    <meta property="og:url" content="{{ $seo->canonical }}">
    <meta property="og:image" content="{{ $seo->image }}">
    <meta property="og:locale" content="en_US">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $seo->title ?: $seo->siteName() }}">
    <meta name="twitter:description" content="{{ $seo->description }}">
    <meta name="twitter:image" content="{{ $seo->image }}">

    <link rel="icon" type="image/png" href="/favicon.png">
    <link rel="apple-touch-icon" href="/favicon.png">
    <link rel="sitemap" type="application/xml" href="/sitemap.xml">
    {!! $seo->jsonLdScripts() !!}
    @vite(['resources/css/app.css', 'resources/js/app.ts'])
</head>
<body>
    {{-- Crawlable snapshot of this page; Vue replaces it on mount. --}}
    <div id="app"><div class="container-site py-32">{!! $seo->body !!}</div></div>
</body>
</html>
