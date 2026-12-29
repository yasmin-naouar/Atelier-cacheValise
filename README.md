# Valise Atelier

Application de gestion des cache-valises : production par lots, charges, ventes, caisse et rentabilité.

L'application fonctionne en local avec [Laragon](https://laragon.org) : Apache, PHP 8.4.1 ou plus récent, MySQL 8.4 et Node 22.
Extensions PHP : `pdo_mysql`, `bcmath`, `gd`, `intl` et `zip`.

## Première installation

Dans le terminal de Laragon, depuis le dossier du projet :

```bash
cp .env.example .env
# Dans .env : remplir DB_PASSWORD si MySQL en a un, ADMIN_EMAIL et ADMIN_PASSWORD
mysql -u root -e "CREATE DATABASE cache_valises CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
mysql -u root -e "CREATE DATABASE cache_valises_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
composer install
php artisan key:generate
php artisan migrate --seed
npm ci
npm run build
```

Ouvrir http://cache-valises.test, ou lancer `php artisan serve` et ouvrir http://127.0.0.1:8000.
Le mot de passe initial doit être changé à la première connexion.

Le site Apache doit pointer vers le dossier `public/` : sinon le fichier `.env` et ses mots de passe sont lisibles depuis le navigateur.

## Commandes utiles

| Action | Commande |
|---|---|
| Démarrer | Laragon, « Démarrer », ou `php artisan serve` |
| Tests | `php artisan test` |
| Mise en forme du code | `php vendor/bin/pint` |
| Reconstruire le style | `npm run build` |
| Mot de passe perdu | `php artisan admin:reset-password` |
| Vérifier les comptes | `php artisan app:check` |
| Données d'essai (base vide) | `php artisan db:seed --class=DemoSeeder` |
| Sauvegarder les données | `mysqldump -u root cache_valises > backups/cache_valises.sql` |

Recette : [docs/RECETTE.md](docs/RECETTE.md).
