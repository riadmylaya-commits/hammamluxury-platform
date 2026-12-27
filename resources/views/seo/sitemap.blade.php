<?php echo '<?xml version="1.0" encoding="UTF-8"?>'; ?>

<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">
@foreach ($pages as $page)
@foreach ($page as $url)
    <url>
        <loc>{{ $url }}</loc>
@foreach ($page as $l => $alt)
        <xhtml:link rel="alternate" hreflang="{{ $l }}" href="{{ $alt }}"/>
@endforeach
    </url>
@endforeach
@endforeach
</urlset>
