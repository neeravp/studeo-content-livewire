@php
    $nonce = \Illuminate\Support\Facades\Vite::cspNonce();
@endphp
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $title ?? __('content-livewire::content.gallery.title') }}</title>
    <link rel="stylesheet" href="/harness.css">
    <script type="module" src="/studeo.js"></script>
    <script type="module" src="/content-livewire.js"></script>
    <style{!! $nonce ? ' nonce="'.e($nonce).'"' : '' !!}>#nprogress .bar { background: var(--content-accent, var(--studeo-color-accent)) !important; }</style>
    @livewireStyles
</head>
<body>
    @persist('toasts')
        <x-studeo::toast-region />
    @endpersist
    <main class="studeo-content-shell">{{ $slot }}</main>
    @livewireScripts
</body>
</html>
