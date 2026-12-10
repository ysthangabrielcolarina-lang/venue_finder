<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Laravel') }}</title>
        <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans text-gray-900 antialiased">
        <div class="flex min-h-screen flex-col items-center bg-gradient-to-br from-indigo-600 to-indigo-800 px-4 pt-10 sm:justify-center sm:pt-0">
            <a href="/" class="flex flex-col items-center gap-3">
                <span class="inline-flex h-20 w-20 items-center justify-center rounded-2xl bg-white shadow-lg"><x-logo class="h-14 w-auto" /></span>
                <span class="text-lg font-semibold text-white">Calauan Venue Finder</span>
            </a>

            <div class="mt-6 w-full overflow-hidden rounded-2xl bg-white px-6 py-6 shadow-xl sm:max-w-md">
                {{ $slot }}
            </div>

            <p class="mt-6 pb-6 text-sm text-indigo-100">Find and reserve event venues in Calauan, Laguna.</p>
        </div>
    </body>
</html>