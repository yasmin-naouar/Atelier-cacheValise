<?php

namespace App\Http\Controllers;

use App\Enums\ExpenseCategory;
use App\Enums\LotStatus;
use App\Http\Requests\CancelRequest;
use App\Http\Requests\ChargeRequest;
use App\Http\Requests\PaymentRequest;
use App\Models\Charge;
use App\Models\ChargePayment;
use App\Models\Lot;
use App\Models\Supplier;
use App\Services\CashService;
use App\Services\ChargeService;
use App\Services\PaymentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ChargeController extends Controller
{
    public function __construct(private ChargeService $charges) {}

    public function index(Request $request): View
    {
        $search = trim($request->string('q'));
        $state = $request->string('etat')->toString();
        $category = ExpenseCategory::tryFrom($request->string('categorie')->toString());

        $charges = Charge::query()
            ->withPaid()
            ->with(['lot', 'supplier'])
            ->when($search !== '', fn ($query) => $query->search($search))
            ->when($category, fn ($query) => $query->where('category', $category))
            ->inState($state)
            ->latest('charge_date')
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('charges.index', compact('charges', 'search', 'state', 'category') + [
            'lots' => $this->usableLots(),
            'suppliers' => Supplier::orderBy('name')->get(),
        ]);
    }

    public function store(ChargeRequest $request): RedirectResponse
    {
        $charge = $this->charges->create($request->validated());

        // Back to the list or to the lot, where the next charge is usually typed.
        return back()->with('success', "Charge {$charge->number} ajoutée.");
    }

    public function show(int $charge, CashService $cash): View
    {
        $charge = Charge::query()->withPaid()->with(['lot.product', 'supplier', 'activities.user'])->findOrFail($charge);

        return view('charges.show', [
            'charge' => $charge,
            'payments' => $charge->payments()->with('charge')->latest('payment_date')->latest('id')->get(),
            'balance' => $cash->balance(),
            'lots' => $this->usableLots($charge),
            'suppliers' => Supplier::orderBy('name')->get(),
        ]);
    }

    public function update(ChargeRequest $request, Charge $charge): RedirectResponse
    {
        $this->charges->update($charge, $request->validated());

        return redirect()->route('charges.show', $charge)->with('success', 'Charge modifiée.');
    }

    public function cancel(CancelRequest $request, Charge $charge): RedirectResponse
    {
        $this->charges->cancel($charge, $request->validated('reason'));

        return redirect()->route('charges.show', $charge)->with('success', 'Charge annulée.');
    }

    public function pay(PaymentRequest $request, Charge $charge, PaymentService $payments): RedirectResponse
    {
        $payments->pay($charge, $request->validated());

        return redirect()->route('charges.show', $charge)->with('success', 'Paiement enregistré.');
    }

    public function cancelPayment(CancelRequest $request, Charge $charge, ChargePayment $payment, PaymentService $payments): RedirectResponse
    {
        $payments->cancel($payment, $request->validated('reason'));

        return redirect()->route('charges.show', $charge)->with('success', 'Paiement annulé.');
    }

    private function usableLots(?Charge $charge = null)
    {
        return Lot::query()
            ->where(fn ($query) => $query->where('status', '!=', LotStatus::Cancelled)->when($charge, fn ($q) => $q->orWhere('id', $charge->lot_id)))
            ->with('product')
            ->latest('production_date')
            ->latest('id')
            ->get();
    }
}
