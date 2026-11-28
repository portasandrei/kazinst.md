{!! '<'.'?xml version="1.0" encoding="UTF-8"?>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">
@foreach ($urls as $u)
@foreach ($u['loc'] as $locale => $loc)
<url>
<loc>{{ $loc }}</loc>
@foreach ($u['loc'] as $l => $href)
<xhtml:link rel="alternate" hreflang="{{ $l }}" href="{{ $href }}"/>
@endforeach
@if (! empty($u['lastmod']))<lastmod>{{ $u['lastmod'] }}</lastmod>@endif
<priority>{{ $u['priority'] }}</priority>
@if (! empty($u['image']))<image:image><image:loc>{{ $u['image'] }}</image:loc></image:image>@endif
</url>
@endforeach
@endforeach
</urlset>
