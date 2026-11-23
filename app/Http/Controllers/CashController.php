<?php

namespace App\Http\Controllers;

use App\Enums\CashMovementType;
use App\Http\Requests\CancelRequest;
use App\Http\Requests\CashMovementRequest;
use App\Models\CashMovement;
use App\Services\CashService;
use App\Support\Period;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CashController extends Controller
{
    public function __construct(private CashService $cash) {}

    public function index(Request $request): View
    {
        $period = Period::fromRequest($request);
        $type = CashMovementType::tryFrom($request->string('type')->toString());
        $search = trim($request->string('q'));

        $movements = $period->apply(CashMovement::query()->withRunningBalance(), 'movement_date')
            ->with(['reversal', 'source'])
            ->when($type, fn ($query) => $query->where('type', $type))
            ->when($search !== '', fn ($query) => $query->where('label', 'like', '%'.addcslashes($search, '\\%_').'%'))
            ->latest('movement_date')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('cash.index', [
            'balance' => $this->cash->balance(),
            'summary' => $this->cash->summary($period),
            'movements' => $movements,
        ] + compact('period', 'type', 'search'));
    }

    public function store(CashMovementRequest $request): RedirectResponse
    {
        $this->cash->recordManual($request->validated());

        return redirect()->route('cash.index')->with('success', 'Mouvement enregistré.');
    }

    public function cancel(CancelRequest $request, CashMovement $movement): RedirectResponse
    {
        $this->cash->cancelManual($movement, $request->validated('reason'));

        return redirect()->route('cash.index')->with('success', 'Mouvement annulé par contre-écriture.');
    }
}
