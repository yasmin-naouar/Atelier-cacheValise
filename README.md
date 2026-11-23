# Valise Atelier

Application de gestion des cache-valises : production par lots, charges, ventes, caisse et rentabilité.

Seul Docker est nécessaire.

## Première installation

```bash
cp .env.example .env
# Dans .env : remplir DB_PASSWORD, DB_ROOT_PASSWORD, ADMIN_EMAIL et ADMIN_PASSWORD
docker compose up -d --build
docker compose exec -u www-data app composer install
docker compose exec -u www-data app php artisan key:generate
docker compose exec -u www-data app php artisan migrate --seed
docker compose run --rm node npm ci
docker compose run --rm node npm run build
```

Ouvrir http://localhost:8001. Le mot de passe initial doit être changé à la première connexion.

## Commandes utiles

| Action | Commande |
|---|---|
| Démarrer | `docker compose up -d` |
| Arrêter | `docker compose down` (ajouter `-v` **efface la base de données**) |
| Tests | `docker compose exec -u www-data app php artisan test` |
| Reconstruire le style | `docker compose run --rm node npm run build` |
| Mot de passe perdu | `docker compose exec -u www-data app php artisan admin:reset-password` |
