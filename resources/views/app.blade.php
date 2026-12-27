<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <script>
        document.documentElement.classList.remove('dark');
    </script>

    <style>
        html {
            background-color: oklch(1 0 0);
        }
    </style>

    <link rel="preload" href="/fonts/pt-sans-cyrillic-400.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="/fonts/pt-sans-cyrillic-700.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="/fonts/pt-sans-latin-400.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="/fonts/pt-sans-latin-700.woff2" as="font" type="font/woff2" crossorigin>

    {{-- The page itself takes over the marked tags, see resources/js/components/system/PageHead.vue --}}
    <title data-inertia="">{{ $page['props']['meta']['title'] ?? config('app.name') }}</title>
    @if($page['props']['meta']['description'] ?? null)
        <meta name="description" content="{{ $page['props']['meta']['description'] }}" data-inertia="description">
    @endif

    <link rel="icon" type="image/x-icon" href="/favicon.ico">

    @if(isset($canonical))
        <link rel="canonical" href="{{ $canonical }}">
    @endif

    @routes
    @vite(['resources/js/app.ts', "resources/js/pages/{$page['component']}.vue"])
    @foreach(\App\Actions\Asset\GetNextPageAssetsAction::run($page['component']) as $asset)
        <link rel="prefetch" href="{{ $asset }}">
    @endforeach
    @inertiaHead
</head>
<body class="font-sans antialiased">
@inertia
</body>
</html>
