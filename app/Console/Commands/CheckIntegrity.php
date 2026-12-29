<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class CheckIntegrity extends Command
{
    protected $signature = 'app:check';

    protected $description = 'Vérifie la cohérence de la caisse, des paiements et des factures (lecture seule)';

    /** Each query returns the rows in error. */
    private const CHECKS = [
        'Le solde de caisse correspond au journal' => "select r.balance, j.total from cash_registers r
            cross join (select coalesce(sum(case direction when 'in' then amount else -amount end), 0) as total from cash_movements) j where r.id = 1 and r.balance <> j.total",
        'La caisse existe' => 'select 1 from (select count(*) as n from cash_registers) c where n <> 1',
        'Chaque règlement client en espèces a son mouvement' => "select p.id from sale_payments p left join cash_movements m on m.dedupe_key = concat('sale_payment:', p.id)
            where p.method = 'cash' and (m.id is null or m.amount <> p.amount or m.direction <> 'in')",
        'Chaque paiement de charge en espèces a son mouvement' => "select p.id from charge_payments p left join cash_movements m on m.dedupe_key = concat('charge_payment:', p.id)
            where p.method = 'cash' and (m.id is null or m.amount <> p.amount or m.direction <> 'out')",
        'Les règlements par virement ou chèque ne touchent pas la caisse' => "select m.id from cash_movements m
            left join sale_payments s on m.dedupe_key = concat('sale_payment:', s.id) left join charge_payments c on m.dedupe_key = concat('charge_payment:', c.id)
            where coalesce(s.method, c.method, 'cash') <> 'cash'",
        'Chaque paiement annulé a sa contre-écriture, et aucun autre' => "select m.id from cash_movements m
            left join sale_payments s on m.dedupe_key = concat('sale_payment:', s.id) left join charge_payments c on m.dedupe_key = concat('charge_payment:', c.id)
            left join cash_movements r on r.reversal_of_id = m.id
            where (s.id is not null or c.id is not null) and (coalesce(s.cancelled_at, c.cancelled_at) is null) <> (r.id is null)",
        'Chaque contre-écriture est l’inverse exact de son mouvement' => 'select r.id from cash_movements r join cash_movements m on m.id = r.reversal_of_id where r.amount <> m.amount or r.direction = m.direction',
        'Aucune facture n’est trop réglée' => 'select s.id from sales s join sale_payments p on p.sale_id = s.id and p.cancelled_at is null group by s.id, s.total having sum(p.amount) > s.total',
        'Aucune charge n’est trop payée' => 'select c.id from charges c join charge_payments p on p.charge_id = c.id and p.cancelled_at is null group by c.id, c.amount having sum(p.amount) > c.amount',
        'Le total de chaque facture correspond à ses lignes' => 'select s.id from sales s left join sale_lines l on l.sale_id = s.id group by s.id, s.total having s.total <> coalesce(sum(l.total), 0)',
        'Chaque facture validée a un numéro et des coûts' => "select s.id from sales s left join sale_lines l on l.sale_id = s.id where s.status <> 'draft' and (s.number is null or l.unit_cost is null)",
        'Aucun document annulé ne garde un paiement' => "select s.id from sales s join sale_payments p on p.sale_id = s.id and p.cancelled_at is null where s.status <> 'validated'
            union all select c.id from charges c join charge_payments p on p.charge_id = c.id and p.cancelled_at is null where c.cancelled_at is not null",
    ];

    public function handle(): int
    {
        $failed = 0;

        foreach (self::CHECKS as $label => $sql) {
            $rows = count(DB::select($sql));
            $failed += $rows ? 1 : 0;
            $rows ? $this->error("✗ $label ($rows)") : $this->info("✓ $label");
        }

        return $failed ? self::FAILURE : self::SUCCESS;
    }
}
