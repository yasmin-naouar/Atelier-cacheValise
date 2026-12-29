# Valise Atelier — gestion des cache-valises

Laravel 13, Blade, Bootstrap 5, MySQL 8.4. Single administrator. UI in French, amounts in DT (3 decimals).

Runs locally on Laragon (Apache, PHP 8.4.1 or later, MySQL 8.4, Node 22). Run the commands in the Laragon terminal, from the project folder.

    php artisan test
    php vendor/bin/pint
    npm run build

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
- `php artisan app:check` verifies the accounts (read only); extend it with every new money rule.
- Sensitive operations are recorded with `ActivityLogger`.
- Business pages go in the `auth` + `password.changed` group of `routes/web.php`; sidebar is `config/navigation.php`.
- Tests use the `cache_valises_test` database.
