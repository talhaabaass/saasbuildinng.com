<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $seo['title'] }}</title>
    <meta name="description" content="{{ $seo['description'] }}">
    <link rel="canonical" href="{{ $seo['canonical'] }}">
    <meta name="robots" content="{{ $seo['noindex'] ? 'noindex, nofollow' : 'index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1' }}">
    @if (! empty($seo['prev']))
        <link rel="prev" href="{{ $seo['prev'] }}">
    @endif
    @if (! empty($seo['next']))
        <link rel="next" href="{{ $seo['next'] }}">
    @endif
    @unless ($seo['noindex'])
        <link rel="alternate" hreflang="{{ str_replace('_', '-', $s['og_locale'] ?: 'en_US') }}" href="{{ $seo['canonical'] }}">
        <link rel="alternate" hreflang="x-default" href="{{ $seo['canonical'] }}">
    @endunless
    @if (! empty($s['google_verification']))
        <meta name="google-site-verification" content="{{ $s['google_verification'] }}">
    @endif
    @if (! empty($s['bing_verification']))
        <meta name="msvalidate.01" content="{{ $s['bing_verification'] }}">
    @endif
    @if (! empty($s['favicon_url']))
        <link rel="icon" href="{{ $s['favicon_url'] }}">
    @endif

    {{-- Open Graph / Twitter --}}
    <meta property="og:site_name" content="{{ $s['site_name'] }}">
    <meta property="og:locale" content="{{ $s['og_locale'] ?: 'en_US' }}">
    <meta property="og:type" content="{{ $seo['type'] }}">
    <meta property="og:title" content="{{ $seo['title'] }}">
    <meta property="og:description" content="{{ $seo['description'] }}">
    <meta property="og:url" content="{{ $seo['canonical'] }}">
    @if ($seo['image'])
        <meta property="og:image" content="{{ $seo['image'] }}">
        <meta property="og:image:alt" content="{{ $seo['image_alt'] }}">
    @endif
    @if ($seo['published'])
        <meta property="article:published_time" content="{{ $seo['published'] }}">
        <meta property="article:modified_time" content="{{ $seo['modified'] }}">
    @endif
    <meta name="twitter:card" content="{{ $seo['image'] ? 'summary_large_image' : 'summary' }}">
    <meta name="twitter:title" content="{{ $seo['title'] }}">
    <meta name="twitter:description" content="{{ $seo['description'] }}">
    @if ($seo['image'])
        <meta name="twitter:image" content="{{ $seo['image'] }}">
        <meta name="twitter:image:alt" content="{{ $seo['image_alt'] }}">
    @endif
    @if (! empty($s['twitter_handle']))
        <meta name="twitter:site" content="{{ $s['twitter_handle'] }}">
    @endif

    @include('partials.design-head')
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    @foreach ($seo['schema'] as $schema)
        <script type="application/ld+json">{!! json_encode(array_filter($schema, fn ($v) => $v !== null), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
    @endforeach

    {{-- Analytics (Site settings > Analytics) --}}
    @if (! empty($s['gtm_id']))
        <script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer','{{ $s['gtm_id'] }}');</script>
    @elseif (! empty($s['ga_measurement_id']))
        <script async src="https://www.googletagmanager.com/gtag/js?id={{ $s['ga_measurement_id'] }}"></script>
        <script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('js',new Date());gtag('config','{{ $s['ga_measurement_id'] }}');</script>
    @endif
    {{-- Custom head code (Site settings > Custom code, admins only) --}}
    @if (! empty($s['head_code']))
        {!! $s['head_code'] !!}
    @endif
</head>
<body class="bg-surface font-body-md text-body-md text-on-surface antialiased selection:bg-primary-container selection:text-on-primary-container">
    @if (! empty($s['gtm_id']))
        <noscript><iframe src="https://www.googletagmanager.com/ns.html?id={{ $s['gtm_id'] }}" height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>
    @endif
    @include('partials.header')

    <main class="w-full pt-24 bg-surface min-h-screen">
        <div class="flex flex-col w-full">
            @yield('content')
        </div>
    </main>

    @include('partials.footer')
    @include('partials.chat-widget')
    @if (! empty($s['body_code']))
        {!! $s['body_code'] !!}
    @endif
</body>
</html>
