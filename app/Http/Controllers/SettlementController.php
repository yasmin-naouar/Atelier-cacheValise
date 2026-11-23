<?php

namespace App\Http\Controllers;

use App\Enums\PaymentMethod;
use App\Models\ChargePayment;
use App\Models\SalePayment;
use App\Support\Period;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettlementController extends Controller
{
    public function index(Request $request): View
    {
        $suppliers = $request->string('type')->toString() === 'fournisseurs';
        $method = PaymentMethod::tryFrom($request->string('mode')->toString());
        $period = Period::fromRequest($request);

        $query = $period->apply($suppliers ? ChargePayment::query()->with('charge.supplier') : SalePayment::query()->with('sale.client'), 'payment_date')
            ->when($method, fn ($q) => $q->where('method', $method));

        return view('settlements.index', [
            'total' => bcadd((string) (clone $query)->whereNull('cancelled_at')->sum('amount'), '0', 3),
            'payments' => $query->latest('payment_date')->latest('id')->paginate(20)->withQueryString(),
        ] + compact('suppliers', 'method', 'period'));
    }
}
