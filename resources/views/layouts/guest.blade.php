<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#059669">
    <link rel="manifest" href="{{ asset('manifest.json') }}">
    @php $guestLogo = \App\Models\Setting::getValue('travel_logo_path', ''); @endphp
    @if (! empty($guestLogo))
        <link rel="icon" href="{{ asset('storage/' . $guestLogo) }}">
    @endif
    <title>@yield('title', 'HaramainOS') — Sistem Manajemen Travel Umroh</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 text-slate-800 antialiased selection:bg-emerald-100 selection:text-emerald-900">
    <div class="min-h-screen flex flex-col justify-center py-8 px-4 sm:px-6 lg:px-8">
        @yield('content')
    </div>
</body>
</html>

