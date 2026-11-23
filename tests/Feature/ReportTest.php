<?php

namespace Tests\Feature;

use App\Models\Charge;
use App\Models\Client;
use App\Models\Lot;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Supplier;
use App\Models\User;
use App\Reports\ReportService;
use App\Reports\ReportTable;
use App\Services\CashService;
use App\Services\PaymentService;
use App\Services\ProductionCostService;
use App\Services\SalesService;
use App\Support\Period;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ReportTest extends TestCase
{
    use RefreshDatabase;

    private Lot $lot;

    private Client $client;

    /**
     * October: 1 250 DT of charges on a lot of 100 (12,500 DT each), 10 sold at 45 = 450 DT.
     * November: 40 sold to a client at 45 = 1 800 DT minus 50 = 1 750 DT, 1 000 DT received in cash;
     * 300 DT paid in cash for a charge of 800 DT; a cancelled invoice and a cancelled charge that must never count.
     */
    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-11-23 10:00:00');
        $this->actingAs(User::factory()->create());

        $product = Product::factory()->create(['reference' => 'CV002', 'name' => 'Moyen']);
        $this->lot = Lot::factory()->finished()->for($product)->create(['number' => 'LOT-2026-001', 'production_date' => '2026-10-01', 'finished_at' => '2026-10-31']);
        $supplier = Supplier::factory()->create(['name' => 'Textiles El Wafa']);
        $fabric = Charge::factory()->for($this->lot)->for($supplier)->create(['charge_date' => '2026-10-05', 'amount' => '800.000']);
        Charge::factory()->for($this->lot)->create(['charge_date' => '2026-10-06', 'category' => 'sewing', 'amount' => '250.000', 'label' => '=1+1']);
        Charge::factory()->for($this->lot)->create(['charge_date' => '2026-10-31', 'category' => 'printing', 'amount' => '200.000']);
        Charge::factory()->for($this->lot)->create(['charge_date' => '2026-11-02', 'amount' => '999.000', 'cancelled_at' => now()]);

        $this->client = Client::factory()->create(['name' => 'Maison du Voyage']);
        $this->sale('2026-10-31', 10);
        $sale = $this->sale('2026-11-01', 40, $this->client, '50');
        $this->pay($sale, '1000', 'cash', '2026-11-10');
        $this->pay($fabric, '300', 'cash', '2026-11-12');
        app(SalesService::class)->cancel($this->sale('2026-11-15', 5, $this->client), 'Erreur');
        app(SalesService::class)->createDraft($this->data('2026-11-16', 7));
    }

    private function data(string $date, int $quantity, ?Client $client = null, string $discount = '0'): array
    {
        return ['client_id' => $client?->id, 'sale_date' => $date, 'lines' => [['lot_id' => $this->lot->id, 'quantity' => $quantity, 'unit_price' => '45', 'discount' => $discount]]];
    }

    private function sale(string $date, int $quantity, ?Client $client = null, string $discount = '0'): Sale
    {
        $sales = app(SalesService::class);

        return $sales->validate($sales->createDraft($this->data($date, $quantity, $client, $discount)));
    }

    private function pay($payable, string $amount, string $method, string $date): void
    {
        app(PaymentService::class)->pay($payable, ['payment_date' => $date, 'amount' => $amount, 'method' => $method, 'idempotency_key' => (string) Str::uuid()]);
    }

    private function table(string $slug, ?string $from = null, ?string $to = null): ReportTable
    {
        return app(ReportService::class)->table($slug, new Period($from, $to));
    }

    private function november(string $slug): ReportTable
    {
        return $this->table($slug, '2026-11-01', '2026-11-30');
    }

    public static function slugs(): array
    {
        return array_map(fn ($slug) => [$slug], array_keys(array_merge(...array_values(ReportService::REPORTS))));
    }

    public function test_figures_of_a_period(): void
    {
        $figures = fn ($from, $to) => app(ReportService::class)->figures(new Period($from, $to));

        $this->assertSame(['sales' => '1750.000', 'cost' => '500.000', 'margin' => '1250.000', 'charges' => '0.000', 'received' => '1000.000', 'paid' => '300.000', 'pieces' => 0], $figures('2026-11-01', '2026-11-30'));
        $this->assertSame(['sales' => '450.000', 'cost' => '125.000', 'margin' => '325.000', 'charges' => '1250.000', 'received' => '0.000', 'paid' => '0.000', 'pieces' => 100], $figures('2026-10-01', '2026-10-31'));
        $this->assertSame('2200.000', $figures(null, null)['sales']);
        $this->assertSame('0.000', $figures('2025-01-01', '2025-12-31')['margin']);
    }

    public function test_situation(): void
    {
        $this->assertSame(
            ['receivable' => '1200.000', 'payable' => '950.000', 'invoices' => 2, 'invoices_due' => 2, 'lots' => 1, 'lots_open' => 0, 'collected' => 45],
            app(ReportService::class)->situation(),
        );
    }

    public function test_sales_reports_agree(): void
    {
        foreach (['ventes-mois', 'ventes-modele', 'ventes-client'] as $slug) {
            $totals = $this->table($slug)->totals;
            $this->assertSame(['2200.000', '625.000', '1575.000', '50', '71,6 %'], [$totals['sales'], $totals['cost'], $totals['margin'], $totals['quantity'], $totals['rate']], $slug);
        }

        $detail = $this->table('ventes-detail')->totals;
        $this->assertSame(['2250.000', '50.000', '2200.000', '625.000', '1575.000'], [$detail['subtotal'], $detail['discount'], $detail['total'], $detail['cost'], $detail['margin']]);
        $this->assertSame(['Octobre 2026', 'Novembre 2026'], array_column($this->table('ventes-mois')->rows, 'label'));
        $this->assertSame(['Maison du Voyage', 'Vente comptoir'], array_column($this->table('ventes-client')->rows, 'label'));
        $this->assertSame('1750.000', $this->november('ventes-modele')->totals['sales']);
        $this->assertArrayNotHasKey('count', $this->table('ventes-modele')->totals);
    }

    public function test_invoices_with_several_lines_are_counted_once(): void
    {
        $sales = app(SalesService::class);
        $line = ['lot_id' => $this->lot->id, 'quantity' => 1, 'unit_price' => '45'];
        $sales->validate($sales->createDraft(['sale_date' => '2026-09-10', 'lines' => [$line, $line, $line]]));

        $row = $this->table('ventes-mois', '2026-09-01', '2026-09-30')->rows[0];
        $this->assertSame([1, 3, '135.000'], [$row['count'], $row['quantity'], $row['sales']]);
        $this->assertSame('135.000', $this->table('ventes-detail', '2026-09-01', '2026-09-30')->totals['total']);
    }

    public function test_charge_reports_agree(): void
    {
        foreach (['charges-categorie' => 'total', 'charges-mois' => 'total', 'charges-lot' => 'total', 'charges-detail' => 'amount', 'couts-lots' => 'cost'] as $slug => $key) {
            $this->assertSame('1250.000', $this->table($slug)->totals[$key], $slug);
        }

        $this->assertSame(['800.000', '250.000', '200.000', '0.000'], array_column($this->table('charges-categorie')->rows, 'total'));
        $this->assertSame('0.000', $this->november('charges-categorie')->totals['total']);
        $this->assertSame([], $this->november('charges-detail')->rows);
        $this->assertSame(['1250.000', '300.000', '950.000'], array_values(array_intersect_key($this->table('charges-detail')->totals, array_flip(['amount', 'paid', 'due']))));
    }

    public function test_lot_cost_report_matches_the_cost_service(): void
    {
        $row = $this->table('couts-lots')->rows[0];
        $cost = app(ProductionCostService::class)->forLot($this->lot);

        $this->assertSame([$cost['total'], $cost['unit']], [$row['cost'], $row['unit']]);
        $this->assertSame([100, 50, 50], [$row['quantity'], $row['sold'], $row['remaining']]);
    }

    public function test_settlements_and_balances(): void
    {
        $this->assertSame('1000.000', $this->november('reglements-clients')->totals['amount']);
        $this->assertSame('300.000', $this->november('paiements-charges')->totals['amount']);
        $this->assertSame('1200.000', $this->table('creances')->totals['due']);
        $this->assertSame('750.000', $this->november('creances')->totals['due']);

        $this->assertEquals([
            ['label' => 'Maison du Voyage', 'in' => '1750.000', 'out' => '1000.000', 'due' => '750.000'],
            ['label' => 'Vente comptoir', 'in' => '0.000', 'out' => '0.000', 'due' => '450.000'],
        ], $this->november('soldes-clients')->rows);
        $this->assertEquals([
            ['label' => 'Textiles El Wafa', 'in' => '0.000', 'out' => '300.000', 'due' => '500.000'],
            ['label' => 'Sans fournisseur', 'in' => '0.000', 'out' => '0.000', 'due' => '450.000'],
        ], $this->november('dettes-fournisseurs')->rows);

        $situation = app(ReportService::class)->situation();
        $this->assertSame($situation['receivable'], $this->table('soldes-clients')->totals['due']);
        $this->assertSame($situation['payable'], $this->table('dettes-fournisseurs')->totals['due']);
    }

    public function test_cash_report_matches_the_caisse(): void
    {
        $totals = $this->table('caisse')->totals;
        $this->assertSame(['1000.000', '300.000', '700.000'], [$totals['in'], $totals['out'], $totals['balance']]);
        $this->assertSame(app(CashService::class)->balance(), $totals['balance']);

        $later = $this->table('caisse', '2026-11-11');
        $this->assertSame('700.000', $later->rows[0]['balance']);
        $this->assertStringContainsString('000,000', $later->note);
    }

    public function test_monthly_series_covers_twelve_months(): void
    {
        $monthly = app(ReportService::class)->monthly(now());

        $this->assertCount(12, $monthly);
        $this->assertSame(['sales' => '1750.000', 'charges' => '0.000'], array_diff_key($monthly[11], ['label' => 1]));
        $this->assertSame(['sales' => '450.000', 'charges' => '1250.000'], array_diff_key($monthly[10], ['label' => 1]));
        $this->assertCount(12, array_unique(array_column(app(ReportService::class)->monthly(now()->setDate(2026, 3, 31)), 'label')));
    }

    #[DataProvider('slugs')]
    public function test_every_report_is_shown_and_exported(string $slug): void
    {
        foreach (['?du=&au=', '?du=2020-01-01&au=2020-01-31'] as $query) {
            $this->get("/rapports/$slug$query")->assertOk();
            $pdf = $this->get("/rapports/$slug/pdf$query")->assertOk();
            $this->assertStringStartsWith('%PDF', $pdf->getContent());
            $excel = $this->get("/rapports/$slug/excel$query")->assertOk();
            $this->assertStringStartsWith('PK', $excel->streamedContent());
        }
    }

    public function test_excel_holds_real_numbers_dates_and_no_formula(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'x').'.xlsx';
        file_put_contents($file, $this->get('/rapports/charges-detail/excel?du=&au=')->assertDownload('charges-detail.xlsx')->streamedContent());
        $sheet = IOFactory::load($file)->getActiveSheet();
        unlink($file);

        $this->assertSame('Date', $sheet->getCell('A4')->getValue());
        $this->assertSame('05/10/2026', $sheet->getCell('A5')->getFormattedValue());
        $this->assertSame(DataType::TYPE_STRING, $sheet->getCell('F6')->getDataType());
        $this->assertSame('=1+1', $sheet->getCell('F6')->getValue());
        $this->assertSame(DataType::TYPE_NUMERIC, $sheet->getCell('G5')->getDataType());
        $this->assertEquals(800, $sheet->getCell('G5')->getValue());
        $this->assertSame('Total', $sheet->getCell('A8')->getValue());
        $this->assertEquals(1250, $sheet->getCell('G8')->getValue());
    }

    public function test_default_period_is_the_current_month_and_the_filter_is_kept(): void
    {
        $this->assertSame('1750.000', $this->get('/rapports')->assertOk()->viewData('figures')['sales']);
        $this->assertSame('2200.000', $this->get('/rapports?du=&au=')->viewData('figures')['sales']);
        $this->assertSame('288.9', $this->get('/rapports')->viewData('change'));
        $this->get('/rapports?du=2026-10-01&au=2026-10-31')->assertSee('du=2026-10-01', false);
        $this->get('/rapports?du=x&au[]=1')->assertOk();
        $this->get('/rapports?du=2026-12-31&au=2026-01-01')->assertOk();
        $this->get('/rapports/ventes-mois/pdf')->assertDownload('ventes-mois_2026-11-01_2026-11-30.pdf');
    }

    public function test_previous_period(): void
    {
        $this->assertEquals(new Period('2026-02-01', '2026-02-28'), (new Period('2026-03-01', '2026-03-31'))->previous());
        $this->assertEquals(new Period('2026-11-01', '2026-11-10'), (new Period('2026-11-11', '2026-11-20'))->previous());
        $this->assertNull((new Period('2026-11-11'))->previous());
    }

    public function test_dashboard(): void
    {
        $response = $this->get('/dashboard')->assertOk()->assertSee('Maison du Voyage');
        $this->assertSame('700.000', $response->viewData('balance'));
        $this->assertSame('1250.000', $response->viewData('figures')['margin']);
    }

    public function test_a_long_report_is_refused_in_pdf_but_not_in_excel(): void
    {
        $row = ['lot_id' => $this->lot->id, 'category' => 'other', 'charge_date' => '2026-06-01', 'label' => 'x', 'quantity' => 1, 'unit_price' => 1, 'amount' => 1];
        DB::table('charges')->insert(array_map(fn ($i) => $row + ['number' => "V$i"], range(1, 501)));

        $this->get('/rapports/charges-detail/pdf?du=&au=')->assertRedirect()->assertSessionHas('error');
        $this->get('/rapports/charges-detail/excel?du=&au=')->assertOk();
        $this->get('/rapports/charges-detail?du=&au=')->assertOk()->assertSee('200 premières lignes sur 504');
    }

    public function test_unknown_report_is_not_found(): void
    {
        foreach (['/rapports/table', '/rapports/figures/pdf', '/rapports/x/excel'] as $uri) {
            $this->get($uri)->assertNotFound();
        }
    }

    public function test_login_is_required(): void
    {
        auth()->logout();

        foreach (['/dashboard', '/rapports', '/rapports/caisse', '/rapports/caisse/pdf', '/rapports/caisse/excel'] as $uri) {
            $this->get($uri)->assertRedirect(route('login'));
        }
    }
}
