@php($lot ??= null)
@php($lotOptions = $lots->mapWithKeys(fn ($l) => [$l->id => "{$l->number} · {$l->product->name}"]))
<div class="row gx-3">
    <div class="col-sm-6"><x-field :form="$form" name="lot_id" type="select" label="Lot" :placeholder="$lot ? null : 'Choisir un lot'" :options="$lotOptions" :value="$charge?->lot_id ?? $lot?->id" required /></div>
    <div class="col-sm-6"><x-field :form="$form" name="charge_date" type="date" label="Date de charge" :value="($charge?->charge_date ?? now())->format('Y-m-d')" required /></div>
    <div class="col-sm-6"><x-field :form="$form" name="category" type="select" label="Catégorie" placeholder="Choisir" :options="\App\Enums\ExpenseCategory::options()" :value="$charge?->category->value" required /></div>
    <div class="col-sm-6"><x-field :form="$form" name="supplier_id" type="select" label="Fournisseur" placeholder="Aucun" :options="$suppliers->pluck('name', 'id')" :value="$charge?->supplier_id" /></div>
</div>
<x-field :form="$form" name="label" label="Désignation" placeholder="Ex. Tissu gris" :value="$charge?->label" required maxlength="200" />
<div data-total>
    <div class="row gx-3">
        <div class="col-sm-4"><x-field :form="$form" name="quantity" label="Quantité" :value="\App\Support\Money::quantity($charge?->quantity ?? '1')" required inputmode="decimal" autocomplete="off" data-factor /></div>
        <div class="col-sm-4"><x-field :form="$form" name="unit" label="Unité" placeholder="mètre, forfait…" :value="$charge?->unit" maxlength="30" /></div>
        <div class="col-sm-4"><x-field :form="$form" name="unit_price" label="Prix unitaire (DT)" placeholder="Ex. 8,000" :value="\App\Support\Money::input($charge?->unit_price)" required inputmode="decimal" autocomplete="off" data-factor /></div>
    </div>
    <p class="form-text mt-0">Pour un forfait, la quantité est 1. <strong>Montant : <output data-total-output>—</output></strong></p>
</div>
