# Valise Atelier — gestion des cache-valises

Laravel 13, Blade, Bootstrap 5, MySQL 8.4. Single administrator. UI in French, amounts in DT (3 decimals).

PHP, Composer and Node run **only in Docker**; never install them on the host.

    docker compose up -d
    docker compose exec -u www-data app php artisan test
    docker compose exec -u www-data app ./vendor/bin/pint
    docker compose run --rm node npm run build

## Rules
- Money is `DECIMAL(15,3)`, computed with bcmath, never floats.
- A payment and its cash movement are saved in one DB transaction, with a unique key against duplicates.
- Only cash payments create cash movements; transfers and cheques never do.
- Validated operations are never deleted: they are cancelled with a reversing entry.
- A sale line copies the lot's unit cost when the sale is validated.
- No stock control: show the remaining quantity of a lot, never block a sale on it.
- `PaymentService` is the only writer of payments, `CashService` of cash movements; `SequenceService` numbers lots, charges and invoices.
- Only finished lots are sold. A sale is a draft (no number), then validated (frozen), then possibly cancelled.
- Lock order: payable or sale, then lots by id, then sequence or cash register.
- Reports: `ReportService` builds one `ReportTable` per slug, shown on screen, in PDF and in Excel. PDF is limited to 500 rows (memory).
- Sensitive operations are recorded with `ActivityLogger`.
- Business pages go in the `auth` + `password.changed` group of `routes/web.php`; sidebar is `config/navigation.php`.
- Tests use the `cache_valises_test` database.
