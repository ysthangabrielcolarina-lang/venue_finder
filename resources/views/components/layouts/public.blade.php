@props(['title' => null, 'full' => false])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ? $title.' | ' : '' }}Calauan Venue Finder</title>

    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="flex min-h-screen flex-col bg-gray-50 font-sans text-gray-900 antialiased">
    @include('partials.role-nav')

    {{-- "full" pages (like the venue list) draw their own wide sections. --}}
    <main class="flex-1 {{ $full ? '' : 'mx-auto w-full max-w-5xl px-4 py-8' }}">
        @if (session('status'))
            <div class="{{ $full ? 'mx-auto max-w-6xl px-4 pt-6' : 'mb-6' }}">
                <div class="flex items-center gap-2 rounded-xl border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">
                    <span class="inline-flex h-5 w-5 items-center justify-center rounded-full bg-green-600 text-xs font-bold text-white" aria-hidden="true">&#10003;</span>
                    {{ session('status') }}
                </div>
            </div>
        @endif

        {{ $slot }}
    </main>

    <footer class="border-t border-gray-200 bg-white">
        <div class="mx-auto flex max-w-6xl flex-col gap-1 px-4 py-6 text-sm text-gray-500 sm:flex-row sm:items-center sm:justify-between">
            <p class="font-medium text-gray-700">Calauan Venue Finder</p>
            <p>Find and reserve event venues in Calauan, Laguna.</p>
        </div>
    </footer>
</body>
</html>