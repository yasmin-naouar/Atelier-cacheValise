<?php

namespace App\Http\Controllers;

use App\Exceptions\BusinessRuleException;
use App\Reports\ExcelExporter;
use App\Reports\ReportService;
use App\Support\Period;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    /** Rows shown on screen; exports contain everything. */
    private const SCREEN_ROWS = 200;

    /** Memory of a PDF grows with its rows: about 210 MB for 500, 500 MB for 1000. */
    private const PDF_ROWS = 500;

    public function __construct(private ReportService $reports) {}

    public function index(Request $request): View
    {
        $period = Period::fromRequestOrMonth($request);
        $figures = $this->reports->figures($period);
        $previous = $period->previous();

        return view('reports.index', [
            'period' => $period,
            'figures' => $figures,
            'change' => $previous ? $this->change($this->reports->figures($previous)['sales'], $figures['sales']) : null,
            'monthly' => $this->reports->monthly(Carbon::parse($period->to ?? now())->min(now()->endOfMonth())),
            'situation' => $this->reports->situation(),
        ]);
    }

    public function show(Request $request, string $report): View
    {
        $period = $this->period($request, $report);
        $table = $this->reports->table($report, $period);

        return view('reports.show', compact('report', 'period', 'table') + ['limit' => self::SCREEN_ROWS]);
    }

    public function pdf(Request $request, string $report): Response
    {
        $period = $this->period($request, $report);
        $table = $this->reports->table($report, $period);

        if (count($table->rows) > self::PDF_ROWS) {
            throw new BusinessRuleException('Ce rapport dépasse '.self::PDF_ROWS.' lignes : réduisez la période ou utilisez l’export Excel.');
        }

        ini_set('memory_limit', '512M');
        set_time_limit(120);

        return Pdf::loadView('reports.pdf', ['table' => $table, 'period' => $period, 'company' => config('company')])
            ->setPaper('a4', 'landscape')
            ->download($this->filename($report, $period, 'pdf'));
    }

    public function excel(Request $request, string $report, ExcelExporter $exporter): StreamedResponse
    {
        $period = $this->period($request, $report);
        $table = $this->reports->table($report, $period);

        return response()->streamDownload(
            fn () => $exporter->write($table, $period, 'php://output'),
            $this->filename($report, $period, 'xlsx'),
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'],
        );
    }

    private function period(Request $request, string $report): Period
    {
        abort_unless(ReportService::find($report), 404);

        return Period::fromRequestOrMonth($request);
    }

    private function filename(string $report, Period $period, string $extension): string
    {
        return implode('_', array_filter([$report, $period->from, $period->to])).".$extension";
    }

    private function change(string $before, string $now): ?string
    {
        return bccomp($before, '0', 3) === 0 ? null : bcround(bcdiv(bcmul(bcsub($now, $before, 3), '100', 3), $before, 6), 1);
    }
}
