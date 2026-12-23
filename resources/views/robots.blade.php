{{-- resources/views/robots.blade.php --}}

@php
    $site = rtrim(config('app.url'), '/');
@endphp

@if (app()->environment('production'))
User-agent: *
Allow: /

# Keep admin, auth, search, and outbound redirect routes out of indexes
Disallow: /dashboard/
Disallow: /login
Disallow: /register
Disallow: /password
Disallow: /profile
Disallow: /reading-list
Disallow: /search
Disallow: /go/

Sitemap: {{ $site }}/sitemap.xml
@else
# Non-production environments: block all crawling
User-agent: *
Disallow: /
@endif
