@php($options = $products->mapWithKeys(fn ($p) => [$p->id => "{$p->reference} · {$p->name}".($p->is_active ? '' : ' (inactif)')]))
<x-field :form="$form" name="product_id" type="select" label="Modèle fabriqué" placeholder="Choisir un modèle" :options="$options" :value="$lot?->product_id" required />
<div class="row gx-3">
    <div class="col-sm-6"><x-field :form="$form" name="quantity" type="number" label="Quantité produite" placeholder="Ex. 100" :value="$lot?->quantity" required min="1" max="1000000" step="1" inputmode="numeric" /></div>
    <div class="col-sm-6"><x-field :form="$form" name="production_date" type="date" label="Date de production" :value="($lot?->production_date ?? now())->format('Y-m-d')" required /></div>
    <div class="col-sm-6"><x-field :form="$form" name="started_at" type="date" label="Date de début" :value="$lot?->started_at?->format('Y-m-d')" /></div>
    @if ($lot?->status === \App\Enums\LotStatus::Finished)
        <div class="col-sm-6"><x-field :form="$form" name="finished_at" type="date" label="Date de fin" :value="$lot->finished_at?->format('Y-m-d')" required /></div>
    @endif
</div>
<x-field :form="$form" name="notes" type="textarea" label="Observations" :value="$lot?->notes" maxlength="2000" />
