<title>{{ $documentTitle }}</title>
@if ($metaDescription)
<meta name="description" content="{{ $metaDescription }}">
@endif
<link rel="canonical" href="{{ $canonicalUrl }}">
@foreach ($alternates as $hreflang => $alternateUrl)
<link rel="alternate" hreflang="{{ $hreflang }}" href="{{ $alternateUrl }}">
@endforeach
@if ($metaRobots)
<meta name="robots" content="{{ $metaRobots }}">
@endif
<meta property="og:type" content="{{ $ogType }}">
<meta property="og:site_name" content="{{ $siteName }}">
<meta property="og:title" content="{{ $ogTitle }}">
<meta property="og:url" content="{{ $canonicalUrl }}">
<meta property="og:locale" content="{{ $ogLocale }}">
@foreach ($ogLocaleAlternates as $alternateLocale)
<meta property="og:locale:alternate" content="{{ $alternateLocale }}">
@endforeach
@if ($metaDescription)
<meta property="og:description" content="{{ $metaDescription }}">
@endif
@if ($metaImage)
<meta property="og:image" content="{{ $metaImage }}">
@endif
<meta name="twitter:card" content="{{ $metaImage ? 'summary_large_image' : 'summary' }}">
@if ($twitterSite)
<meta name="twitter:site" content="{{ $twitterSite }}">
@endif
<meta name="twitter:title" content="{{ $ogTitle }}">
@if ($metaDescription)
<meta name="twitter:description" content="{{ $metaDescription }}">
@endif
@if ($metaImage)
<meta name="twitter:image" content="{{ $metaImage }}">
@endif
@if ($jsonLd)
<script type="application/ld+json">{!! $jsonLd !!}</script>
@endif
