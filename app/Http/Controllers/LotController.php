<?php

namespace App\Http\Controllers;

use App\Enums\LotStatus;
use App\Http\Requests\CancelRequest;
use App\Http\Requests\LotRequest;
use App\Models\Lot;
use App\Models\Product;
use App\Models\Supplier;
use App\Services\LotService;
use App\Services\ProductionCostService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class LotController extends Controller
{
    public function __construct(private LotService $lots) {}

    public function index(Request $request): View
    {
        $search = trim($request->string('q'));
        $status = LotStatus::tryFrom($request->string('etat')->toString());

        $lots = Lot::query()
            ->withSold()
            ->with('product')
            ->when($search !== '', fn ($query) => $query->search($search))
            ->when($status, fn ($query) => $query->where('status', $status))
            ->orderByDesc('production_date')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('lots.index', [
            'lots' => $lots,
            'search' => $search,
            'status' => $status,
            'products' => Product::active()->orderBy('reference')->get(),
        ]);
    }

    public function store(LotRequest $request): RedirectResponse
    {
        $lot = $this->lots->create($request->validated());

        return redirect()->route('lots.show', $lot)->with('success', "Lot {$lot->number} créé.");
    }

    public function show(Lot $lot, ProductionCostService $costs): View
    {
        return view('lots.show', [
            'cost' => $costs->forLot($lot),
            'charges' => $lot->charges()->withPaid()->with('supplier')->latest('charge_date')->latest('id')->get(),
            'suppliers' => Supplier::orderBy('name')->get(),
            'lot' => $lot->load('product', 'activities.user'),
            'products' => Product::query()
                ->where(fn ($query) => $query->where('is_active', true)->orWhere('id', $lot->product_id))
                ->orderBy('reference')
                ->get(),
        ]);
    }

    public function update(LotRequest $request, Lot $lot): RedirectResponse
    {
        $this->lots->update($lot, $request->validated());

        return redirect()->route('lots.show', $lot)->with('success', 'Lot modifié.');
    }

    public function finish(Request $request, Lot $lot): RedirectResponse
    {
        $data = $request->validate(
            ['finished_at' => ['required', 'date_format:Y-m-d', 'after_or_equal:2000-01-01', 'before_or_equal:today']],
            attributes: ['finished_at' => 'date de fin'],
        );

        $this->lots->finish($lot, $data['finished_at']);

        return redirect()->route('lots.show', $lot)->with('success', 'Lot terminé.');
    }

    public function reopen(Lot $lot): RedirectResponse
    {
        $this->lots->reopen($lot);

        return redirect()->route('lots.show', $lot)->with('success', 'Lot remis en préparation.');
    }

    public function cancel(CancelRequest $request, Lot $lot): RedirectResponse
    {
        $this->lots->cancel($lot, $request->validated('reason'));

        return redirect()->route('lots.show', $lot)->with('success', 'Lot annulé.');
    }
}
