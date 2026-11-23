<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} · {{ config('app.name') }}</title>
    @vite(['resources/scss/app.scss', 'resources/js/app.js'])
</head>
<body>
    <main class="guest">
        <div class="guest-card">
            <div class="mb-4"><x-brand /></div>
            <div class="card"><div class="card-body">{{ $slot }}</div></div>
        </div>
    </main>
</body>
</html>
