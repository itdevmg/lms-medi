<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" @class(['dark' => ($appearance ?? 'system') == 'dark'])>

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#003399">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="LMS">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">

    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}?v=4">
    <link rel="apple-touch-icon" href="{{ asset('icons/icon-192.png') }}">

    @fonts

    @viteReactRefresh
    @php
        $component = $page['component'];
        $module = \Illuminate\Support\Str::kebab(\Illuminate\Support\Str::before($component, '/'));
        $pagePath = \Illuminate\Support\Str::after($component, '/');
        $pageEntry = str_contains($component, '/')
            ? "resources/js/modules/{$module}/pages/{$pagePath}.tsx"
            : "resources/js/core/pages/{$component}.tsx";
    @endphp
    @vite(['resources/css/app.css', 'resources/js/app.tsx', $pageEntry])
    <x-inertia::head>
        <title>{{ config('app.name', 'Laravel') }}</title>
    </x-inertia::head>
</head>

<body class="font-sans antialiased">
    <x-inertia::app />
</body>

</html>