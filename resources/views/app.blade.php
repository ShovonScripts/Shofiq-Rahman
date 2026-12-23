<!DOCTYPE html>
<html lang="bn" dir="ltr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">

  {{-- CSRF for forms/AJAX --}}
  <meta name="csrf-token" content="{{ csrf_token() }}">

  {{-- Preconnect to self and Google Fonts for faster asset & typography loading --}}
  <link rel="preconnect" href="{{ url('/') }}">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Hind+Siliguri:wght@400;500;600;700&family=Inter:wght@400;500;600;700&family=Noto+Serif+Bengali:wght@400;600;700&display=swap" rel="stylesheet">

  {{-- Server-rendered SEO, Open Graph, Twitter Card & JSON-LD (for crawlers & social scrapers) --}}
  @php
    use App\Models\Setting;

    $allSettings  = Setting::allCached();
    $siteName     = $allSettings['site_name'] ?? config('app.name');
    $tagline      = $allSettings['tagline'] ?? '';
    $defaultTitle = $allSettings['meta_title'] ?? $siteName;
    $defaultDesc  = $allSettings['meta_description'] ?? ($tagline ?: $siteName);
    $metaKeywords = $allSettings['meta_keywords'] ?? '';
    $defaultImg   = $allSettings['meta_image'] ?? null;
    $defaultImg   = $defaultImg && ! str_starts_with($defaultImg, 'http') ? asset($defaultImg) : $defaultImg;

    $favicon      = $allSettings['site_favicon_url'] ?? null;
    $faviconUrl   = $favicon && ! str_starts_with($favicon, 'http') ? asset($favicon) : $favicon;

    $socialRaw    = $allSettings['social_links'] ?? null;
    $socialLinks  = $socialRaw ? json_decode($socialRaw, true) : [];
    $sameAs       = is_array($socialLinks) ? array_values(array_filter($socialLinks)) : [];

    // Dynamic per-page SSR metadata extracted from Inertia props
    $pageProps    = $page['props'] ?? [];
    $ogType       = 'website';
    $ogTitle      = $defaultTitle;
    $ogDesc       = $defaultDesc;
    $ogImage      = $defaultImg;

    if (! empty($pageProps['post']) && is_array($pageProps['post'])) {
        $p       = $pageProps['post'];
        $ogType  = 'article';
        $ogTitle = data_get($p, 'meta.title') ?: (data_get($p, 'title') ?: $defaultTitle);
        $ogDesc  = data_get($p, 'meta.description') ?: (data_get($p, 'excerpt') ?: $defaultDesc);
        $ogImage = data_get($p, 'cover_url') ?: $defaultImg;
    } elseif (! empty($pageProps['book']) && is_array($pageProps['book'])) {
        $b       = $pageProps['book'];
        $ogType  = 'book';
        $ogTitle = data_get($b, 'meta.title') ?: (data_get($b, 'title') ?: $defaultTitle);
        $ogDesc  = data_get($b, 'meta.description') ?: (data_get($b, 'subtitle') ?: $defaultDesc);
        $ogImage = data_get($b, 'cover_url') ?: $defaultImg;
    } elseif (! empty($pageProps['profile']) && is_array($pageProps['profile'])) {
        $pr      = $pageProps['profile'];
        $ogType  = 'profile';
        $ogTitle = data_get($pr, 'pen_name') ?: (data_get($pr, 'name') ?: $defaultTitle);
        $ogImage = data_get($pr, 'cover_url') ?: (data_get($pr, 'avatar_url') ?: $defaultImg);
    } elseif (! empty($pageProps['series']) && is_array($pageProps['series'])) {
        $sr      = $pageProps['series'];
        $ogTitle = data_get($sr, 'title') ?: $defaultTitle;
        $ogDesc  = data_get($sr, 'description') ?: $defaultDesc;
    }

    $canonicalUrl = url()->current();
    $siteRoot     = rtrim(config('app.url', url('/')), '/');

    $websiteSchema = [
        '@context' => 'https://schema.org',
        '@type' => 'WebSite',
        'name' => $siteName,
        'url' => $siteRoot,
        'description' => $defaultDesc,
        'inLanguage' => 'bn',
        'potentialAction' => [
            '@type' => 'SearchAction',
            'target' => $siteRoot . '/search?q={search_term_string}',
            'query-input' => 'required name=search_term_string',
        ],
    ];

    $personSchema = array_filter([
        '@context' => 'https://schema.org',
        '@type' => 'Person',
        'name' => $siteName,
        'alternateName' => 'Shofiq Rahman',
        'url' => $siteRoot,
        'image' => $defaultImg,
        'description' => $defaultDesc,
        'sameAs' => $sameAs ?: null,
    ]);
  @endphp

  <title inertia>{{ $ogTitle }}</title>
  <meta name="description" content="{{ e($ogDesc) }}">
  @if ($metaKeywords)
    <meta name="keywords" content="{{ e($metaKeywords) }}">
  @endif
  <meta name="author" content="{{ e($siteName) }}">
  <meta name="robots" content="{{ app()->environment('production') ? 'index, follow, max-image-preview:large, max-snippet:-1' : 'noindex, nofollow' }}">
  <link rel="canonical" href="{{ $canonicalUrl }}">

  {{-- Open Graph --}}
  <meta property="og:locale" content="bn_BD">
  <meta property="og:type" content="{{ $ogType }}">
  <meta property="og:site_name" content="{{ e($siteName) }}">
  <meta property="og:title" content="{{ e($ogTitle) }}">
  <meta property="og:description" content="{{ e($ogDesc) }}">
  <meta property="og:url" content="{{ $canonicalUrl }}">
  @if ($ogImage)
    <meta property="og:image" content="{{ $ogImage }}">
    <meta property="og:image:alt" content="{{ e($ogTitle) }}">
  @endif

  {{-- Twitter / X Card --}}
  <meta name="twitter:card" content="{{ $ogImage ? 'summary_large_image' : 'summary' }}">
  <meta name="twitter:title" content="{{ e($ogTitle) }}">
  <meta name="twitter:description" content="{{ e($ogDesc) }}">
  @if ($ogImage)
    <meta name="twitter:image" content="{{ $ogImage }}">
  @endif

  {{-- Structured Data (JSON-LD) --}}
  <script type="application/ld+json">{!! json_encode($websiteSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
  <script type="application/ld+json">{!! json_encode($personSchema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>

  {{-- Discoverable feed & sitemap (SEO) --}}
  <link rel="alternate" type="application/rss+xml" title="{{ e($siteName) }} RSS" href="{{ url('/feed') }}">
  <link rel="sitemap"   type="application/xml"      title="Sitemap"         href="{{ url('/sitemap.xml') }}">

  {{-- Favicon: Settings > site_favicon_url if set, else default --}}
  @if ($faviconUrl)
    <link rel="icon" href="{{ $faviconUrl }}">
    <link rel="apple-touch-icon" href="{{ $faviconUrl }}">
  @else
    <link rel="icon" href="{{ url('/favicon.ico') }}">
  @endif

  {{-- Theme color for mobile address bar tinting --}}
  <meta name="theme-color" content="#0f172a">

  {{-- Ziggy: exposes window.Ziggy so route() works client-side. --}}
  @routes

  {{-- Vite entry --}}
  @vite('resources/js/app.js')

  {{-- Inertia-managed head tags --}}
  @inertiaHead
</head>
<body class="font-sans antialiased">
  <noscript>
    <div style="padding:1rem; background:#fee2e2; color:#7f1d1d; text-align:center;">
      This site requires JavaScript to run. Please enable it in your browser.
    </div>
  </noscript>

  @inertia
</body>
</html>
