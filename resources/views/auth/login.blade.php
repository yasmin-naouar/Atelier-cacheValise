<x-guest-layout title="Connexion">
    <h1 class="h3 mb-1">Connexion</h1>
    <p class="text-secondary mb-4">Accédez à la gestion de votre atelier.</p>

    <form method="POST" action="{{ route('login') }}">
        @csrf
        <x-field name="email" type="email" label="Adresse e-mail" required autofocus autocomplete="username" />
        <x-field name="password" type="password" label="Mot de passe" required autocomplete="current-password" />
        <div class="form-check mb-4">
            <input class="form-check-input" type="checkbox" name="remember" value="1" id="remember">
            <label class="form-check-label" for="remember">Rester connecté</label>
        </div>
        <button class="btn btn-primary w-100" type="submit">Se connecter</button>
    </form>
</x-guest-layout>
