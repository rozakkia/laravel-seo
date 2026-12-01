{!! '<?xml version="1.0" encoding="UTF-8"?>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">
@foreach ($entries as $entry)
<url>
<loc>{{ $entry->url }}</loc>
@if ($entry->lastmod)
<lastmod>{{ $entry->lastmod->format(DATE_ATOM) }}</lastmod>
@endif
@if ($entry->changefreq)
<changefreq>{{ $entry->changefreq }}</changefreq>
@endif
@foreach ($entry->alternates as $hreflang => $alternateUrl)
<xhtml:link rel="alternate" hreflang="{{ $hreflang }}" href="{{ $alternateUrl }}"/>
@endforeach
@if ($entry->priority !== null)
<priority>{{ number_format($entry->priority, 1) }}</priority>
@endif
</url>
@endforeach
</urlset>
