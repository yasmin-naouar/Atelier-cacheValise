<?php

namespace App\Reports;

use App\Enums\CashMovementType;
use App\Enums\ExpenseCategory;
use App\Enums\LotStatus;
use App\Enums\PaymentMethod;
use App\Models\CashMovement;
use App\Services\CashService;
use App\Support\Money;
use App\Support\Period;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Cancelled charges, invoices and payments are excluded everywhere but in the cash journal,
 * where a cancellation appears as a reversing entry.
 */
class ReportService
{
    /** slug => [title, description]; the method is the slug in camel case. */
    public const REPORTS = [
        'Ventes' => [
            'ventes-mois' => ['Ventes par mois', 'Chiffre d’affaires, coût des produits vendus et marge brute.'],
            'ventes-modele' => ['Ventes par modèle', 'Quantités, chiffre d’affaires et marge de chaque modèle.'],
            'ventes-client' => ['Ventes par client', 'Chiffre d’affaires et marge de chaque client.'],
            'ventes-detail' => ['Détail des ventes', 'Toutes les factures validées.'],
        ],
        'Charges et production' => [
            'charges-categorie' => ['Charges par catégorie', 'Tissu, couture, impression et autres.'],
            'charges-mois' => ['Charges par mois', 'Charges de chaque mois par catégorie.'],
            'charges-lot' => ['Charges par lot', 'Charges de la période, par lot et par catégorie.'],
            'charges-detail' => ['Détail des charges', 'Toutes les charges avec leur reste à payer.'],
            'couts-lots' => ['Coût des lots', 'Coût total et unitaire des lots produits dans la période.'],
        ],
        'Règlements et soldes' => [
            'reglements-clients' => ['Règlements clients', 'Encaissements de la période.'],
            'creances' => ['Créances restantes', 'Factures de la période non soldées à ce jour.'],
            'soldes-clients' => ['Soldes clients', 'Facturé et encaissé dans la période, solde dû à ce jour.'],
            'paiements-charges' => ['Paiements de charges', 'Paiements effectués dans la période.'],
            'dettes-fournisseurs' => ['Dettes fournisseurs', 'Charges et paiements de la période, dette à ce jour.'],
        ],
        'Caisse' => [
            'caisse' => ['Journal de caisse', 'Entrées, sorties et solde après chaque mouvement.'],
        ],
    ];

    public function __construct(private CashService $cash) {}

    public static function find(string $slug): ?array
    {
        return collect(self::REPORTS)->collapse()->get($slug);
    }

    public function table(string $slug, Period $period): ReportTable
    {
        return $this->{Str::camel($slug)}(self::find($slug)[0], $period);
    }

    /**
     * Key figures of a period.
     *
     * @return array{sales: string, cost: string, margin: string, charges: string, received: string, paid: string, pieces: int}
     */
    public function figures(Period $period): array
    {
        $sales = $this->saleLines($period)->selectRaw('coalesce(sum(l.total), 0) as sales, coalesce(sum(l.unit_cost * l.quantity), 0) as cost')->first();

        return [
            'sales' => $this->money($sales->sales),
            'cost' => $this->money($sales->cost),
            'margin' => bcsub((string) $sales->sales, (string) $sales->cost, 3),
            'charges' => $this->money($this->charges($period)->sum('c.amount')),
            'received' => $this->money($this->salePayments($period)->sum('p.amount')),
            'paid' => $this->money($this->chargePayments($period)->sum('p.amount')),
            'pieces' => (int) $period->apply(DB::table('lots')->where('status', LotStatus::Finished->value), 'finished_at')->sum('quantity'),
        ];
    }

    /**
     * Situation today, whatever the period.
     *
     * @return array{receivable: string, payable: string, invoices: int, invoices_due: int, lots: int, lots_open: int, collected: int|null}
     */
    public function situation(): array
    {
        $all = new Period;
        $invoiced = $this->money(DB::table('sales')->where('status', 'validated')->sum('total'));
        $received = $this->money($this->salePayments($all)->sum('p.amount'));
        $lots = DB::table('lots')->where('status', '!=', LotStatus::Cancelled->value);

        return [
            'receivable' => bcsub($invoiced, $received, 3),
            'payable' => bcsub($this->money($this->charges($all)->sum('c.amount')), $this->money($this->chargePayments($all)->sum('p.amount')), 3),
            'invoices' => DB::table('sales')->where('status', 'validated')->count(),
            'invoices_due' => $this->unpaidSales($all)->count(),
            'lots' => (clone $lots)->count(),
            'lots_open' => (clone $lots)->where('status', LotStatus::Preparation->value)->count(),
            'collected' => bccomp($invoiced, '0', 3) > 0 ? (int) bcdiv(bcmul($received, '100', 3), $invoiced, 0) : null,
        ];
    }

    /**
     * Sales and charges of the 12 months ending with the given one.
     *
     * @return list<array{label: string, sales: string, charges: string}>
     */
    public function monthly(Carbon $last): array
    {
        $first = $last->copy()->startOfMonth()->subMonthsNoOverflow(11);
        $period = new Period($first->format('Y-m-d'), $last->copy()->endOfMonth()->format('Y-m-d'));
        $sales = $this->saleLines($period)->groupByRaw("date_format(s.sale_date, '%Y-%m')")->selectRaw("date_format(s.sale_date, '%Y-%m') as month, sum(l.total) as total")->pluck('total', 'month');
        $charges = $this->charges($period)->groupByRaw("date_format(c.charge_date, '%Y-%m')")->selectRaw("date_format(c.charge_date, '%Y-%m') as month, sum(c.amount) as total")->pluck('total', 'month');

        return array_map(function (int $i) use ($first, $sales, $charges) {
            $month = $first->copy()->addMonthsNoOverflow($i);
            $key = $month->format('Y-m');

            return ['label' => Str::ucfirst($month->translatedFormat('M Y')), 'sales' => $this->money($sales[$key] ?? 0), 'charges' => $this->money($charges[$key] ?? 0)];
        }, range(0, 11));
    }

    /**
     * @return array<string, string> label => amount
     */
    public function chargesByCategory(Period $period): array
    {
        $sums = $this->charges($period)->groupBy('c.category')->selectRaw('c.category, sum(c.amount) as total')->pluck('total', 'category');

        return collect(ExpenseCategory::cases())->mapWithKeys(fn ($c) => [$c->label() => $this->money($sums[$c->value] ?? 0)])->all();
    }

    private function ventesMois(string $title, Period $period): ReportTable
    {
        $rows = $this->saleLines($period)
            ->groupByRaw("date_format(s.sale_date, '%Y-%m')")
            ->orderBy('month')
            ->selectRaw("date_format(s.sale_date, '%Y-%m') as month, ".self::SALES_FIGURES)
            ->get()
            ->map(fn ($row) => ['label' => $this->monthName($row->month)] + $this->salesFigures($row));

        return $this->salesTable($title, [Column::text('label', 'Mois')], $rows->all());
    }

    private function ventesModele(string $title, Period $period): ReportTable
    {
        $rows = $this->saleLines($period)
            ->join('products as m', 'm.id', '=', 'l.product_id')
            ->groupBy('m.id', 'm.reference', 'm.name')
            ->orderBy('m.reference')
            ->selectRaw('m.reference, m.name, '.self::SALES_FIGURES)
            ->get()
            ->map(fn ($row) => ['reference' => $row->reference, 'name' => $row->name] + $this->salesFigures($row));

        return $this->salesTable($title, [Column::text('reference', 'Référence'), Column::text('name', 'Modèle')], $rows->all(), countTotal: false);
    }

    private function ventesClient(string $title, Period $period): ReportTable
    {
        $rows = $this->saleLines($period)
            ->leftJoin('clients as k', 'k.id', '=', 's.client_id')
            ->groupBy('k.id', 'k.name')
            ->orderByRaw('k.name is null, k.name')
            ->selectRaw('k.name, '.self::SALES_FIGURES)
            ->get()
            ->map(fn ($row) => ['label' => $row->name ?? 'Vente comptoir'] + $this->salesFigures($row));

        return $this->salesTable($title, [Column::text('label', 'Client')], $rows->all());
    }

    private function ventesDetail(string $title, Period $period): ReportTable
    {
        $rows = $this->saleLines($period)
            ->groupBy('s.id', 's.sale_date', 's.number', 's.client_name', 's.subtotal', 's.discount_total', 's.total')
            ->orderBy('s.sale_date')->orderBy('s.id')
            ->selectRaw('s.sale_date, s.number, s.client_name, s.subtotal, s.discount_total, s.total, sum(l.unit_cost * l.quantity) as cost')
            ->get()
            ->map(fn ($row) => [
                'date' => $row->sale_date, 'number' => $row->number, 'client' => $row->client_name ?? 'Vente comptoir',
                'subtotal' => $row->subtotal, 'discount' => $row->discount_total, 'total' => $row->total,
                'cost' => $this->money($row->cost), 'margin' => bcsub($row->total, $row->cost, 3),
            ]);

        return new ReportTable($title, [
            Column::date('date', 'Date'), Column::text('number', 'Facture'), Column::text('client', 'Client'), Column::money('subtotal', 'Sous-total'),
            Column::money('discount', 'Remises'), Column::money('total', 'Total'), Column::money('cost', 'Coût'), Column::money('margin', 'Marge brute'),
        ], $rows->all());
    }

    private function chargesCategorie(string $title, Period $period): ReportTable
    {
        $data = $this->charges($period)->groupBy('c.category')->selectRaw('c.category, count(*) as n, sum(c.amount) as total')->get()->keyBy('category');

        return new ReportTable($title, [Column::text('label', 'Catégorie'), Column::int('count', 'Nombre'), Column::money('total', 'Montant')],
            array_map(fn (ExpenseCategory $c) => ['label' => $c->label(), 'count' => $data[$c->value]->n ?? 0, 'total' => $this->money($data[$c->value]->total ?? 0)], ExpenseCategory::cases()));
    }

    private function chargesMois(string $title, Period $period): ReportTable
    {
        $rows = $this->charges($period)->groupByRaw("date_format(c.charge_date, '%Y-%m')")->orderBy('month')
            ->selectRaw("date_format(c.charge_date, '%Y-%m') as month, ".$this->categorySums())->get()
            ->map(fn ($row) => ['label' => $this->monthName($row->month)] + $this->categoryCells($row));

        return new ReportTable($title, [Column::text('label', 'Mois'), ...$this->categoryColumns()], $rows->all());
    }

    private function chargesLot(string $title, Period $period): ReportTable
    {
        $rows = $this->charges($period)
            ->join('lots as t', 't.id', '=', 'c.lot_id')->join('products as m', 'm.id', '=', 't.product_id')
            ->groupBy('t.id', 't.number', 'm.reference', 'm.name')->orderBy('t.number')
            ->selectRaw('t.number, m.reference, m.name, '.$this->categorySums())->get()
            ->map(fn ($row) => ['lot' => $row->number, 'product' => "{$row->reference} · {$row->name}"] + $this->categoryCells($row));

        return new ReportTable($title, [Column::text('lot', 'Lot'), Column::text('product', 'Modèle'), ...$this->categoryColumns()], $rows->all());
    }

    private function chargesDetail(string $title, Period $period): ReportTable
    {
        $paid = '(select coalesce(sum(p.amount), 0) from charge_payments p where p.charge_id = c.id and p.cancelled_at is null)';
        $rows = $this->charges($period)
            ->join('lots as t', 't.id', '=', 'c.lot_id')->leftJoin('suppliers as f', 'f.id', '=', 'c.supplier_id')
            ->orderBy('c.charge_date')->orderBy('c.id')
            ->selectRaw("c.charge_date, c.number, t.number as lot, f.name as supplier, c.category, c.label, c.amount, $paid as paid")->get()
            ->map(fn ($row) => [
                'date' => $row->charge_date, 'number' => $row->number, 'lot' => $row->lot, 'supplier' => $row->supplier ?? '—',
                'category' => ExpenseCategory::from($row->category)->label(), 'label' => $row->label,
                'amount' => $row->amount, 'paid' => $this->money($row->paid), 'due' => bcsub($row->amount, $row->paid, 3),
            ]);

        return new ReportTable($title, [
            Column::date('date', 'Date'), Column::text('number', 'Pièce'), Column::text('lot', 'Lot'), Column::text('supplier', 'Fournisseur'), Column::text('category', 'Catégorie'),
            Column::text('label', 'Désignation'), Column::money('amount', 'Montant'), Column::money('paid', 'Payé'), Column::money('due', 'Reste'),
        ], $rows->all());
    }

    private function coutsLots(string $title, Period $period): ReportTable
    {
        $rows = $period->apply(DB::table('lots as t'), 't.production_date')
            ->join('products as m', 'm.id', '=', 't.product_id')
            ->where('t.status', '!=', LotStatus::Cancelled->value)->orderBy('t.number')
            ->selectRaw("t.number, m.reference, m.name, t.status, t.quantity,
                (select coalesce(sum(c.amount), 0) from charges c where c.lot_id = t.id and c.cancelled_at is null) as cost,
                (select coalesce(sum(l.quantity), 0) from sale_lines l join sales s on s.id = l.sale_id where l.lot_id = t.id and s.status = 'validated') as sold")
            ->get()
            ->map(fn ($row) => [
                'lot' => $row->number, 'product' => "{$row->reference} · {$row->name}", 'status' => LotStatus::from($row->status)->label(),
                'quantity' => $row->quantity, 'sold' => (int) $row->sold, 'remaining' => $row->quantity - $row->sold,
                'cost' => $this->money($row->cost), 'unit' => bcround(bcdiv($row->cost, (string) $row->quantity, 10), 3),
            ]);

        return new ReportTable($title, [
            Column::text('lot', 'Lot'), Column::text('product', 'Modèle'), Column::text('status', 'État'), Column::int('quantity', 'Produite'), Column::int('sold', 'Vendue'),
            Column::int('remaining', 'Restante'), Column::money('cost', 'Coût total'), Column::money('unit', 'Coût unitaire', total: false),
        ], $rows->all(), note: 'Le coût comprend toutes les charges du lot, quelle que soit leur date.');
    }

    private function reglementsClients(string $title, Period $period): ReportTable
    {
        $rows = $this->salePayments($period)->orderBy('p.payment_date')->orderBy('p.id')
            ->selectRaw('p.payment_date, s.number, s.client_name, p.method, p.reference, p.amount')->get()
            ->map(fn ($row) => [
                'date' => $row->payment_date, 'number' => $row->number, 'client' => $row->client_name ?? 'Vente comptoir',
                'method' => PaymentMethod::from($row->method)->label(), 'reference' => $row->reference, 'amount' => $row->amount,
            ]);

        return new ReportTable($title, [
            Column::date('date', 'Date'), Column::text('number', 'Facture'), Column::text('client', 'Client'), Column::text('method', 'Mode'), Column::text('reference', 'Référence'), Column::money('amount', 'Montant'),
        ], $rows->all());
    }

    private function creances(string $title, Period $period): ReportTable
    {
        $rows = $this->unpaidSales($period)->orderBy('s.sale_date')->orderBy('s.id')->get()
            ->map(fn ($row) => [
                'date' => $row->sale_date, 'number' => $row->number, 'client' => $row->client_name ?? 'Vente comptoir',
                'total' => $row->total, 'paid' => $this->money($row->paid), 'due' => bcsub($row->total, $row->paid, 3),
            ]);

        return new ReportTable($title, [
            Column::date('date', 'Date'), Column::text('number', 'Facture'), Column::text('client', 'Client'), Column::money('total', 'Total'), Column::money('paid', 'Encaissé'), Column::money('due', 'Reste à payer'),
        ], $rows->all());
    }

    private function soldesClients(string $title, Period $period): ReportTable
    {
        $sales = fn (Period $p) => $p->apply(DB::table('sales as s')->where('s.status', 'validated'), 's.sale_date');

        return $this->balances($title, 'Client', 'Vente comptoir', DB::table('clients')->pluck('name', 'id')->all(), ['Facturé (période)', 'Encaissé (période)', 'Solde dû à ce jour'],
            $this->byKey($sales($period), 's.client_id', 's.total'), $this->byKey($this->salePayments($period), 's.client_id', 'p.amount'),
            $this->byKey($sales(new Period), 's.client_id', 's.total'), $this->byKey($this->salePayments(new Period), 's.client_id', 'p.amount'));
    }

    private function paiementsCharges(string $title, Period $period): ReportTable
    {
        $rows = $this->chargePayments($period)->leftJoin('suppliers as f', 'f.id', '=', 'c.supplier_id')->orderBy('p.payment_date')->orderBy('p.id')
            ->selectRaw('p.payment_date, c.number, c.label, f.name as supplier, p.method, p.reference, p.amount')->get()
            ->map(fn ($row) => [
                'date' => $row->payment_date, 'number' => $row->number, 'label' => $row->label, 'supplier' => $row->supplier ?? '—',
                'method' => PaymentMethod::from($row->method)->label(), 'reference' => $row->reference, 'amount' => $row->amount,
            ]);

        return new ReportTable($title, [
            Column::date('date', 'Date'), Column::text('number', 'Pièce'), Column::text('label', 'Désignation'), Column::text('supplier', 'Fournisseur'),
            Column::text('method', 'Mode'), Column::text('reference', 'Référence'), Column::money('amount', 'Montant'),
        ], $rows->all());
    }

    private function dettesFournisseurs(string $title, Period $period): ReportTable
    {
        return $this->balances($title, 'Fournisseur', 'Sans fournisseur', DB::table('suppliers')->pluck('name', 'id')->all(), ['Charges (période)', 'Payé (période)', 'Dette à ce jour'],
            $this->byKey($this->charges($period), 'c.supplier_id', 'c.amount'), $this->byKey($this->chargePayments($period), 'c.supplier_id', 'p.amount'),
            $this->byKey($this->charges(new Period), 'c.supplier_id', 'c.amount'), $this->byKey($this->chargePayments(new Period), 'c.supplier_id', 'p.amount'));
    }

    private function caisse(string $title, Period $period): ReportTable
    {
        $summary = $this->cash->summary($period);
        $rows = $period->apply(CashMovement::query()->withRunningBalance(), 'movement_date')->orderBy('movement_date')->orderBy('id')->toBase()->get()
            ->map(fn ($row) => [
                'date' => $row->movement_date, 'type' => CashMovementType::from($row->type)->label(), 'label' => $row->label.($row->notes ? " — {$row->notes}" : ''),
                'in' => $row->direction === 'in' ? $row->amount : null, 'out' => $row->direction === 'out' ? $row->amount : null, 'balance' => $row->running_balance,
            ]);

        return new ReportTable($title, [
            Column::date('date', 'Date'), Column::text('type', 'Type'), Column::text('label', 'Libellé'), Column::money('in', 'Entrée'), Column::money('out', 'Sortie'), Column::money('balance', 'Solde', total: false),
        ], $rows->all(), ['balance' => $summary['closing']],
            'Solde au début : '.Money::format($summary['opening']).' · Solde à la fin : '.Money::format($summary['closing']).'. Les mouvements annulés et leurs contre-écritures sont compris.');
    }

    private const SALES_FIGURES = 'count(distinct s.id) as n, sum(l.quantity) as quantity, sum(l.total) as sales, sum(l.unit_cost * l.quantity) as cost';

    private function saleLines(Period $period): Builder
    {
        return $period->apply(DB::table('sales as s')->join('sale_lines as l', 'l.sale_id', '=', 's.id')->where('s.status', 'validated'), 's.sale_date');
    }

    private function charges(Period $period): Builder
    {
        return $period->apply(DB::table('charges as c')->whereNull('c.cancelled_at'), 'c.charge_date');
    }

    private function salePayments(Period $period): Builder
    {
        return $period->apply(DB::table('sale_payments as p')->join('sales as s', 's.id', '=', 'p.sale_id')->whereNull('p.cancelled_at'), 'p.payment_date');
    }

    private function chargePayments(Period $period): Builder
    {
        return $period->apply(DB::table('charge_payments as p')->join('charges as c', 'c.id', '=', 'p.charge_id')->whereNull('p.cancelled_at'), 'p.payment_date');
    }

    private function unpaidSales(Period $period): Builder
    {
        $paid = '(select coalesce(sum(p.amount), 0) from sale_payments p where p.sale_id = s.id and p.cancelled_at is null)';

        return $period->apply(DB::table('sales as s')->where('s.status', 'validated')->whereRaw("s.total > $paid"), 's.sale_date')
            ->selectRaw("s.sale_date, s.number, s.client_name, s.total, $paid as paid");
    }

    /**
     * @return array<int, string> sums by id, 0 for none
     */
    private function byKey(Builder $query, string $key, string $amount): array
    {
        return $query->groupBy($key)->selectRaw("coalesce($key, 0) as k, sum($amount) as total")->pluck('total', 'k')->all();
    }

    private function balances(string $title, string $label, string $none, array $names, array $headings, array $in, array $out, array $allIn, array $allOut): ReportTable
    {
        asort($names, SORT_NATURAL | SORT_FLAG_CASE);
        $rows = [];

        foreach ($names + [0 => $none] as $id => $name) {
            $row = ['label' => $name, 'in' => $this->money($in[$id] ?? 0), 'out' => $this->money($out[$id] ?? 0), 'due' => bcsub((string) ($allIn[$id] ?? '0'), (string) ($allOut[$id] ?? '0'), 3)];

            if (array_filter([$row['in'], $row['out'], $row['due']], fn ($v) => bccomp($v, '0', 3) !== 0)) {
                $rows[] = $row;
            }
        }

        return new ReportTable($title, [Column::text('label', $label), Column::money('in', $headings[0]), Column::money('out', $headings[1]), Column::money('due', $headings[2])], $rows);
    }

    private function salesFigures(object $row): array
    {
        return ['count' => $row->n, 'quantity' => (int) $row->quantity, 'sales' => $row->sales, 'cost' => $this->money($row->cost), 'margin' => bcsub($row->sales, $row->cost, 3), 'rate' => $this->rate($row->sales, $row->cost)];
    }

    /**
     * @param  bool  $countTotal  false when one invoice can be counted on several rows
     */
    private function salesTable(string $title, array $first, array $rows, bool $countTotal = true): ReportTable
    {
        $sales = array_reduce($rows, fn ($sum, $row) => bcadd($sum, $row['sales'], 3), '0');
        $cost = array_reduce($rows, fn ($sum, $row) => bcadd($sum, $row['cost'], 3), '0');

        return new ReportTable($title, [
            ...$first, Column::int('count', 'Factures', $countTotal), Column::int('quantity', 'Quantité'), Column::money('sales', 'Chiffre d’affaires'),
            Column::money('cost', 'Coût des produits'), Column::money('margin', 'Marge brute'), Column::text('rate', 'Taux'),
        ], $rows, ['rate' => $this->rate($sales, $cost)]);
    }

    private function rate(string $sales, string $cost): string
    {
        return bccomp($sales, '0', 3) === 0 ? '' : str_replace('.', ',', bcround(bcdiv(bcmul(bcsub($sales, $cost, 3), '100', 3), $sales, 6), 1)).' %';
    }

    private function categorySums(): string
    {
        return implode(', ', array_map(fn (ExpenseCategory $c) => "sum(case when c.category = '{$c->value}' then c.amount else 0 end) as {$c->value}", ExpenseCategory::cases())).', sum(c.amount) as total';
    }

    private function categoryCells(object $row): array
    {
        return array_map($this->money(...), ['fabric' => $row->fabric, 'sewing' => $row->sewing, 'printing' => $row->printing, 'other' => $row->other, 'total' => $row->total]);
    }

    private function categoryColumns(): array
    {
        return [...array_map(fn (ExpenseCategory $c) => Column::money($c->value, $c->label()), ExpenseCategory::cases()), Column::money('total', 'Total')];
    }

    private function monthName(string $month): string
    {
        return Str::ucfirst(Carbon::createFromFormat('!Y-m', $month)->translatedFormat('F Y'));
    }

    private function money(mixed $value): string
    {
        return bcadd((string) ($value ?? '0'), '0', 3);
    }
}
