<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ config('app.name') }} - @yield('title', 'Login')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-screen relative flex items-center justify-center" style="background: linear-gradient(135deg, #1a3978 0%, #2451a8 60%, #1a3978 100%);">

    <!-- Subtle orange glow accents -->
    <div class="absolute inset-0 overflow-hidden pointer-events-none">
        <div class="absolute -top-32 -left-32 w-96 h-96 rounded-full opacity-10" style="background: radial-gradient(circle, #f07820, transparent);"></div>
        <div class="absolute -bottom-32 -right-32 w-96 h-96 rounded-full opacity-10" style="background: radial-gradient(circle, #f07820, transparent);"></div>
    </div>

    <div class="relative z-10 w-full flex items-center justify-center px-4 py-12">
        {{ $slot }}
    </div>

    @livewireScripts
</body>
</html>
