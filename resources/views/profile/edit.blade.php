<x-app-layout title="Mon profil" section="Compte">
    <x-page-header title="Mon profil" eyebrow="Compte · Sécurité" subtitle="Vos informations de connexion." />

    @if ($user->must_change_password)
        <div class="note mb-4" role="alert">
            <strong>Choisissez un nouveau mot de passe.</strong>
            Le mot de passe initial doit être remplacé avant d’utiliser l’application.
        </div>
    @endif

    <div class="row g-4">
        <div class="col-lg-6 {{ $user->must_change_password ? 'order-2' : '' }}">
            <section class="card h-100"><div class="card-body">
                <h2 class="h5 mb-3">Informations</h2>
                <form method="POST" action="{{ route('profile.update') }}">
                    @csrf
                    @method('PATCH')
                    <x-field name="name" label="Nom" :value="$user->name" required autocomplete="name" />
                    <x-field name="email" type="email" label="Adresse e-mail" :value="$user->email" required autocomplete="username" />
                    <button class="btn btn-primary" type="submit">Enregistrer</button>
                </form>
            </div></section>
        </div>
        <div class="col-lg-6">
            <section class="card h-100"><div class="card-body">
                <h2 class="h5 mb-3">Mot de passe</h2>
                <form method="POST" action="{{ route('password.update') }}">
                    @csrf
                    @method('PUT')
                    <x-field name="current_password" type="password" label="Mot de passe actuel" bag="updatePassword" required autocomplete="current-password" />
                    <x-field name="password" type="password" label="Nouveau mot de passe" bag="updatePassword" help="10 caractères minimum, avec des lettres et des chiffres." required autocomplete="new-password" />
                    <x-field name="password_confirmation" type="password" label="Confirmer le nouveau mot de passe" bag="updatePassword" required autocomplete="new-password" />
                    <button class="btn btn-primary" type="submit">Modifier le mot de passe</button>
                </form>
            </div></section>
        </div>
    </div>
</x-app-layout>
