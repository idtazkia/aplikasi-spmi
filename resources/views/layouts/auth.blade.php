<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ config('app.name') }} - @yield('title', 'Login')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-screen relative flex items-center justify-center" style="background: linear-gradient(135deg, #12244A 0%, #1C3568 45%, #1E4699 100%);">

    <div class="relative z-10 w-full flex items-center justify-center px-4 py-10 sm:py-12">
        {{ $slot }}
    </div>

    @livewireScripts
</body>
</html>
