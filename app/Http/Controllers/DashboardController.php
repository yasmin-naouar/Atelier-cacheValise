<?php

namespace App\Http\Controllers;

use App\Models\Charge;
use App\Models\Sale;
use App\Reports\ReportService;
use App\Services\CashService;
use App\Support\Period;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(ReportService $reports, CashService $cash): View
    {
        $month = Period::month(now());

        return view('dashboard', [
            'balance' => $cash->balance(),
            'figures' => $reports->figures($month),
            'situation' => $reports->situation(),
            'monthly' => $reports->monthly(now()),
            'categories' => $reports->chargesByCategory($month),
            'sales' => Sale::query()->withPaid()->with('client')->latest('sale_date')->latest('id')->limit(5)->get(),
            'charges' => Charge::query()->withPaid()->with(['lot', 'supplier'])->latest('charge_date')->latest('id')->limit(5)->get(),
        ]);
    }
}
