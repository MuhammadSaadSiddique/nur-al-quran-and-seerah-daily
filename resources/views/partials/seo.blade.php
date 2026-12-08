@php
    $seoTitle = $seoTitle ?? config('seo.title');
    $seoDescription = $seoDescription ?? config('seo.description');
    $seoKeywords = $seoKeywords ?? config('seo.keywords');
    $seoImage = $seoImage ?? asset(config('seo.image'));
    $seoCanonical = $seoCanonical ?? url()->current();
    $seoRobots = $seoRobots ?? 'index, follow';
    $seoType = $seoType ?? 'website';
    $seoImageAlt = $seoImageAlt ?? config('seo.image_alt');
    $seoAuthor = $seoAuthor ?? config('seo.author');
    $seoImageIsDefault = $seoImage === asset(config('seo.image'));
@endphp
<title>{{ $seoTitle }}</title>
<meta name="description" content="{{ $seoDescription }}">
<meta name="keywords" content="{{ $seoKeywords }}">
<meta name="author" content="{{ $seoAuthor }}">
<meta name="application-name" content="{{ config('seo.site_name') }}">
<meta name="robots" content="{{ $seoRobots }}">
<meta name="googlebot" content="{{ $seoRobots }}, max-image-preview:large, max-snippet:-1, max-video-preview:-1">
<meta name="theme-color" content="{{ config('seo.theme_color') }}">
<meta name="apple-mobile-web-app-title" content="{{ config('seo.site_name') }}">
<link rel="canonical" href="{{ $seoCanonical }}">

<meta property="og:type" content="{{ $seoType }}">
<meta property="og:url" content="{{ $seoCanonical }}">
<meta property="og:title" content="{{ $seoTitle }}">
<meta property="og:description" content="{{ $seoDescription }}">
<meta property="og:image" content="{{ $seoImage }}">
<meta property="og:image:alt" content="{{ $seoImageAlt }}">
@if($seoImageIsDefault)
<meta property="og:image:type" content="image/png">
<meta property="og:image:width" content="{{ config('seo.image_width') }}">
<meta property="og:image:height" content="{{ config('seo.image_height') }}">
@endif
<meta property="og:site_name" content="{{ config('seo.site_name') }}">
<meta property="og:locale" content="{{ str_replace('-', '_', app()->getLocale()) }}">

<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="{{ $seoTitle }}">
<meta name="twitter:description" content="{{ $seoDescription }}">
<meta name="twitter:image" content="{{ $seoImage }}">
<meta name="twitter:image:alt" content="{{ $seoImageAlt }}">
