<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
    <url>
        <loc>{{ $homepage }}</loc>
    </url>
    <url>
        <loc>{{ $blog }}</loc>
    </url>
    @foreach ($articles as $article)
        <url>
            <loc>{{ $article }}</loc>
        </url>
    @endforeach
</urlset>
