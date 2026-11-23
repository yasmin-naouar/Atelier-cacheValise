<?php

namespace App\Http\Controllers;

use App\Exceptions\BusinessRuleException;
use App\Http\Requests\ClientRequest;
use App\Models\Client;
use App\Models\SalePayment;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ClientController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim($request->string('q'));
        $state = $request->string('etat')->toString();

        $clients = Client::query()
            ->withBalance()
            ->when($search !== '', fn ($query) => $query->search($search))
            ->when($state === 'due', fn ($query) => $query->having('due_total', '>', 0))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('clients.index', compact('clients', 'search', 'state'));
    }

    public function store(ClientRequest $request, ActivityLogger $logger): RedirectResponse
    {
        DB::transaction(function () use ($request, $logger) {
            $logger->log('client.created', Client::create($request->validated()));
        });

        return redirect()->route('clients.index')->with('success', 'Client ajouté.');
    }

    public function show(int $client): View
    {
        return view('clients.show', [
            'client' => Client::query()->withBalance()->with('activities.user')->withCount('sales')->findOrFail($client),
            'sales' => Client::findOrFail($client)->sales()->withPaid()->with('client')->latest('sale_date')->latest('id')->paginate(15, pageName: 'factures'),
            'payments' => SalePayment::query()
                ->whereHas('sale', fn ($query) => $query->where('client_id', $client))
                ->with('sale.client')->latest('payment_date')->latest('id')->paginate(15, pageName: 'reglements'),
        ]);
    }

    public function update(ClientRequest $request, Client $client, ActivityLogger $logger): RedirectResponse
    {
        DB::transaction(function () use ($request, $client, $logger) {
            $before = $client->attributesToArray();
            $client->update($request->validated());

            if ($changed = array_keys(Arr::except($client->getChanges(), 'updated_at'))) {
                $logger->log('client.updated', $client, [
                    'before' => Arr::only($before, $changed),
                    'after' => Arr::only($client->attributesToArray(), $changed),
                ]);
            }
        });

        return redirect()->route('clients.show', $client)->with('success', 'Client modifié.');
    }

    public function destroy(Client $client, ActivityLogger $logger): RedirectResponse
    {
        DB::transaction(function () use ($client, $logger) {
            $client = Client::query()->lockForUpdate()->findOrFail($client->id);

            if ($client->sales()->exists()) {
                throw new BusinessRuleException('Ce client a des factures : il ne peut pas être supprimé.');
            }

            $logger->log('client.deleted', $client, ['name' => $client->name]);
            $client->delete();
        });

        return redirect()->route('clients.index')->with('success', 'Client supprimé.');
    }
}
