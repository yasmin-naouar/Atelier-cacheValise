<?php

namespace App\Http\Controllers;

use App\Enums\LotStatus;
use App\Http\Requests\CancelRequest;
use App\Http\Requests\PaymentRequest;
use App\Http\Requests\SaleRequest;
use App\Models\Client;
use App\Models\Lot;
use App\Models\Sale;
use App\Models\SalePayment;
use App\Services\CashService;
use App\Services\PaymentService;
use App\Services\SalesService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class SaleController extends Controller
{
    public function __construct(private SalesService $sales) {}

    public function index(Request $request): View
    {
        $search = trim($request->string('q'));
        $state = $request->string('etat')->toString();

        $sales = Sale::query()
            ->withPaid()
            ->with('client')
            ->when($search !== '', fn ($query) => $query->search($search))
            ->inState($state)
            ->latest('sale_date')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('sales.index', compact('sales', 'search', 'state'));
    }

    public function create(Request $request): View
    {
        return $this->form(new Sale(['client_id' => $request->integer('client') ?: null]));
    }

    public function store(SaleRequest $request): RedirectResponse
    {
        $sale = $this->sales->createDraft($request->validated());

        return redirect()->route('sales.show', $sale)->with('success', 'Brouillon enregistré. Vérifiez-le, puis validez la facture.');
    }

    public function show(int $sale, CashService $cash): View
    {
        $sale = Sale::query()->withPaid()->with(['client', 'lines.lot.product', 'activities.user'])->findOrFail($sale);

        return view('sales.show', [
            'sale' => $sale,
            'payments' => $sale->payments()->with('sale.client')->latest('payment_date')->latest('id')->get(),
            'balance' => $cash->balance(),
            'overselling' => $sale->isDraft() ? $this->sales->overselling($sale) : [],
        ]);
    }

    public function edit(Sale $sale): View|RedirectResponse
    {
        return $sale->isDraft() ? $this->form($sale) : redirect()->route('sales.show', $sale);
    }

    public function update(SaleRequest $request, Sale $sale): RedirectResponse
    {
        $this->sales->updateDraft($sale, $request->validated());

        return redirect()->route('sales.show', $sale)->with('success', 'Brouillon modifié.');
    }

    public function destroy(Sale $sale): RedirectResponse
    {
        $this->sales->deleteDraft($sale);

        return redirect()->route('sales.index')->with('success', 'Brouillon supprimé.');
    }

    public function validateSale(Sale $sale): RedirectResponse
    {
        $sale = $this->sales->validate($sale);

        return redirect()->route('sales.show', $sale)->with('success', "Facture {$sale->number} validée.");
    }

    public function cancel(CancelRequest $request, Sale $sale): RedirectResponse
    {
        $this->sales->cancel($sale, $request->validated('reason'));

        return redirect()->route('sales.show', $sale)->with('success', 'Facture annulée.');
    }

    public function pay(PaymentRequest $request, Sale $sale, PaymentService $payments): RedirectResponse
    {
        $payments->pay($sale, $request->validated());

        return redirect()->route('sales.show', $sale)->with('success', 'Règlement enregistré.');
    }

    public function cancelPayment(CancelRequest $request, Sale $sale, SalePayment $payment, PaymentService $payments): RedirectResponse
    {
        $payments->cancel($payment, $request->validated('reason'));

        return redirect()->route('sales.show', $sale)->with('success', 'Règlement annulé.');
    }

    public function pdf(int $sale): Response
    {
        $sale = Sale::query()->withPaid()->with('lines.lot')->findOrFail($sale);
        abort_if($sale->isDraft(), 404);

        return Pdf::loadView('sales.pdf', ['sale' => $sale, 'company' => config('company')])
            ->setPaper('a4')
            ->stream("{$sale->number}.pdf");
    }

    private function form(Sale $sale): View
    {
        return view('sales.form', [
            'sale' => $sale,
            'clients' => Client::orderBy('name')->get(),
            'lots' => Lot::query()
                ->withSold()
                ->with('product')
                ->where('status', LotStatus::Finished)
                ->latest('production_date')
                ->latest('id')
                ->get(),
        ]);
    }
}
