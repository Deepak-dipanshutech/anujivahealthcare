{!! '<'.'?xml version="1.0" encoding="UTF-8"?'.'>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
    <url><loc>{{ route('home') }}</loc></url>
    <url><loc>{{ route('shop') }}</loc></url>
    <url><loc>{{ route('consultation') }}</loc></url>
    <url><loc>{{ route('contact') }}</loc></url>
    @foreach($categories as $c)<url><loc>{{ route('category', $c->slug) }}</loc></url>@endforeach
    @foreach($products as $p)<url><loc>{{ route('product', $p->slug) }}</loc>@if($p->updated_at)<lastmod>{{ $p->updated_at->toDateString() }}</lastmod>@endif</url>@endforeach
    @foreach($pages as $p)<url><loc>{{ route('page', $p->slug) }}</loc></url>@endforeach
</urlset>
