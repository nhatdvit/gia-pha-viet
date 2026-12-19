<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#4a0f17">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="{{ $clan->shortName() }}">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <link rel="icon" href="{{ asset('images/icon.svg') }}" type="image/svg+xml">
    <link rel="apple-touch-icon" href="{{ asset('images/icon-192.png') }}">
    <title>@yield('title', config('app.name'))</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=be-vietnam-pro:400,500,600|playfair-display:600,700&subset=vietnamese,latin" rel="stylesheet">
    @vite(['resources/scss/app.scss', 'resources/js/app.js'])
</head>
<body>
    @yield('body')

    <div class="nh-toast-stack" x-data="toasts" @toast.window="push($event)">
        <template x-for="t in items" :key="t.id">
            <div class="toast show align-items-center border-0 mb-2 text-white" :class="t.type === 'error' ? 'bg-danger' : 'nh-toast-ok'" role="alert">
                <div class="d-flex"><div class="toast-body" x-text="t.message"></div></div>
            </div>
        </template>
    </div>

    @if (session('status'))
        <div x-data x-init="$nextTick(() => window.dispatchEvent(new CustomEvent('toast', { detail: { message: @js(session('status')) } })))"></div>
    @endif
</body>
</html>
