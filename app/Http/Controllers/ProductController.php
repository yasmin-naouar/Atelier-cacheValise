<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProductRequest;
use App\Models\Product;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim($request->string('q'));
        $state = $request->string('etat')->toString();

        $products = Product::query()
            ->withCount('lots')
            ->when($search !== '', fn ($query) => $query->search($search))
            ->when(in_array($state, ['actif', 'inactif'], true), fn ($query) => $query->where('is_active', $state === 'actif'))
            ->orderBy('reference')
            ->paginate(15)
            ->withQueryString();

        return view('products.index', compact('products', 'search', 'state'));
    }

    public function store(ProductRequest $request, ActivityLogger $logger): RedirectResponse
    {
        DB::transaction(function () use ($request, $logger) {
            $product = Product::create($request->validated());
            $logger->log('product.created', $product);
        });

        return redirect()->route('products.index')->with('success', 'Modèle ajouté.');
    }

    public function update(ProductRequest $request, Product $product, ActivityLogger $logger): RedirectResponse
    {
        DB::transaction(function () use ($request, $product, $logger) {
            $before = $product->attributesToArray();
            $product->update($request->validated());

            if ($changed = array_keys(Arr::except($product->getChanges(), 'updated_at'))) {
                $logger->log('product.updated', $product, [
                    'before' => Arr::only($before, $changed),
                    'after' => Arr::only($product->attributesToArray(), $changed),
                ]);
            }
        });

        return back()->with('success', 'Modèle modifié.');
    }

    /**
     * The wanted state is sent explicitly, so repeating the request changes nothing.
     */
    public function setActive(Request $request, Product $product, ActivityLogger $logger): RedirectResponse
    {
        $active = (bool) $request->validate(['is_active' => ['required', 'boolean']])['is_active'];

        DB::transaction(function () use ($product, $active, $logger) {
            $product->update(['is_active' => $active]);

            if ($product->wasChanged('is_active')) {
                $logger->log($active ? 'product.activated' : 'product.deactivated', $product);
            }
        });

        return back()->with('success', $active ? 'Modèle activé.' : 'Modèle désactivé.');
    }
}
