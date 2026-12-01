@php
    // CMS screens use the admin style sheet; the public site and CMS previews use the site one.
    $isAdmin = request()->is('admin', 'admin/*') && ! request()->is('admin/preview/*');
    $preload = $page['props']['seo']['preloadImage'] ?? null;

    // The screen's own script is asked for with the page, so the browser does not wait for the main script to find it.
    $screen = 'src/pages/'.($page['component'] ?? '').'.jsx';
    $built = public_path('build/manifest.json');
    $listed = is_file($built) && array_key_exists($screen, json_decode(file_get_contents($built), true) ?: []);
    $entries = array_merge([$isAdmin ? 'src/styles/admin.scss' : 'src/styles/site.scss', 'src/app.jsx'], $listed ? [$screen] : []);
@endphp
<!DOCTYPE html>
<html lang="en-IN">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="theme-color" content="#5D24FC">
        <link rel="icon" href="/favicon.ico" sizes="any">
        <link rel="icon" href="/images/favicon.svg" type="image/svg+xml">
        @if ($isAdmin)
            <meta name="robots" content="noindex, nofollow">
        @endif
        @if (isset($preload['href']))
            <link rel="preload" as="image" href="{{ $preload['href'] }}" fetchpriority="high">
        @elseif ($preload)
            <link rel="preload" as="image" type="{{ $preload['type'] }}" imagesrcset="{{ $preload['srcset'] }}" imagesizes="{{ $preload['sizes'] }}" fetchpriority="high">
        @endif
        @viteReactRefresh
        @vite($entries)
        @inertiaHead
    </head>
    <body>
        @inertia
    </body>
</html>
