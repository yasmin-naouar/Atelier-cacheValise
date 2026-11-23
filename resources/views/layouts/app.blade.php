<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} · {{ config('app.name') }}</title>
    @vite(['resources/scss/app.scss', 'resources/js/app.js'])
</head>
<body>
    <a href="#contenu" class="visually-hidden-focusable">Aller au contenu</a>
    @include('layouts.sidebar')

    <div class="app-main">
        <header class="topbar">
            <button class="btn btn-outline-soft d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebar" aria-controls="sidebar" aria-label="Ouvrir le menu">
                <i class="bi bi-list" aria-hidden="true"></i>
            </button>
            <nav aria-label="Fil d’Ariane" class="d-none d-sm-block">
                <span class="text-secondary">{{ $section }} /</span>
                <span class="fw-semibold" aria-current="page">{{ $title }}</span>
            </nav>
            <span class="ms-auto text-secondary d-none d-md-inline">
                <i class="bi bi-calendar3 me-1" aria-hidden="true"></i>{{ \Illuminate\Support\Str::ucfirst(now()->translatedFormat('l j F Y')) }}
            </span>
            <div class="dropdown ms-auto ms-md-0">
                <button class="btn btn-outline-soft dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <i class="bi bi-person" aria-hidden="true"></i>
                    <span class="d-none d-sm-inline">{{ auth()->user()->name }}</span>
                    <span class="visually-hidden">Menu du compte</span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><a class="dropdown-item" href="{{ route('profile.edit') }}">Mon profil</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button class="dropdown-item" type="submit">Se déconnecter</button>
                        </form>
                    </li>
                </ul>
            </div>
        </header>

        <main id="contenu" class="page">
            @if (session('success'))
                <div class="alert alert-success alert-dismissible" role="status">
                    {{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
                </div>
            @endif
            @if (session('error'))
                <div class="alert alert-danger alert-dismissible" role="alert">
                    {{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
                </div>
            @endif
            {{ $slot }}
        </main>
    </div>
</body>
</html>
