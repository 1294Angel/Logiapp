<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name', 'Laravel') }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600&display=swap" rel="stylesheet" />
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="font-sans antialiased bg-gray-950 text-white">

    <div class="min-h-screen flex flex-col items-center justify-center px-4 py-12">

        {{-- Logo --}}
        <a href="/" class="flex items-center gap-2.5 mb-8">
            <div class="w-9 h-9 rounded-xl bg-amber-500 flex items-center justify-center">
                <svg class="w-5 h-5 text-gray-950" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 20l-5.447-2.724A1 1 0 013 16.382V5.618a1 1 0 011.447-.894L9 7m0 13l6-3m-6 3V7m6 10l4.553 2.276A1 1 0 0021 18.382V7.618a1 1 0 00-.553-.894L15 4m0 13V4m0 0L9 7"/>
                </svg>
            </div>
            <span class="font-bold text-lg tracking-tight text-white">LogiApp</span>
        </a>

        {{-- Card --}}
        <div class="w-full max-w-md bg-gray-900 border border-white/10 rounded-2xl p-8 shadow-2xl">
            {{ $slot }}
        </div>

        <p class="mt-6 text-xs text-gray-600 flex gap-4">
            <a href="/" class="hover:text-amber-500 transition">← Back to home</a>
            <a href="{{ route('privacy') }}" class="hover:text-amber-500 transition">Privacy Notice</a>
        </p>
    </div>

</body>
</html>
