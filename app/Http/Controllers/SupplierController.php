<?php

namespace App\Http\Controllers;

use App\Enums\ExpenseCategory;
use App\Exceptions\BusinessRuleException;
use App\Http\Requests\SupplierRequest;
use App\Models\ChargePayment;
use App\Models\Supplier;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SupplierController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim($request->string('q'));
        $type = ExpenseCategory::tryFrom($request->string('etat')->toString());

        $suppliers = Supplier::query()
            ->withBalance()
            ->when($search !== '', fn ($query) => $query->search($search))
            ->when($type, fn ($query) => $query->where('type', $type))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('suppliers.index', compact('suppliers', 'search', 'type'));
    }

    public function store(SupplierRequest $request, ActivityLogger $logger): RedirectResponse
    {
        DB::transaction(function () use ($request, $logger) {
            $logger->log('supplier.created', Supplier::create($request->validated()));
        });

        return redirect()->route('suppliers.index')->with('success', 'Fournisseur ajouté.');
    }

    public function show(int $supplier): View
    {
        return view('suppliers.show', [
            'supplier' => Supplier::query()->withBalance()->with('activities.user')->withCount('charges')->findOrFail($supplier),
            'charges' => Supplier::findOrFail($supplier)->charges()->withPaid()->with('lot')->latest('charge_date')->latest('id')->paginate(15, pageName: 'charges'),
            'payments' => ChargePayment::query()
                ->whereHas('charge', fn ($query) => $query->where('supplier_id', $supplier))
                ->with('charge.supplier')->latest('payment_date')->latest('id')->paginate(15, pageName: 'paiements'),
        ]);
    }

    public function update(SupplierRequest $request, Supplier $supplier, ActivityLogger $logger): RedirectResponse
    {
        DB::transaction(function () use ($request, $supplier, $logger) {
            $before = $supplier->attributesToArray();
            $supplier->update($request->validated());

            if ($changed = array_keys(Arr::except($supplier->getChanges(), 'updated_at'))) {
                $logger->log('supplier.updated', $supplier, [
                    'before' => Arr::only($before, $changed),
                    'after' => Arr::only($supplier->attributesToArray(), $changed),
                ]);
            }
        });

        return redirect()->route('suppliers.show', $supplier)->with('success', 'Fournisseur modifié.');
    }

    public function destroy(Supplier $supplier, ActivityLogger $logger): RedirectResponse
    {
        DB::transaction(function () use ($supplier, $logger) {
            $supplier = Supplier::query()->lockForUpdate()->findOrFail($supplier->id);

            if ($supplier->charges()->exists()) {
                throw new BusinessRuleException('Ce fournisseur a des charges : il ne peut pas être supprimé.');
            }

            $logger->log('supplier.deleted', $supplier, ['name' => $supplier->name]);
            $supplier->delete();
        });

        return redirect()->route('suppliers.index')->with('success', 'Fournisseur supprimé.');
    }
}
