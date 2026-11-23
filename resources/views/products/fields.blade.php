<x-field :form="$form" name="reference" label="Référence" placeholder="Ex. CV001" :value="$product?->reference" required maxlength="30" />
<x-field :form="$form" name="name" label="Désignation" placeholder="Ex. Cache-valise petit" :value="$product?->name" required maxlength="150" />
<div class="row gx-3">
    <div class="col-sm-6">
        <x-field :form="$form" name="suggested_price" label="Prix conseillé (DT)" placeholder="Ex. 35,000" :value="\App\Support\Money::input($product?->suggested_price)" required inputmode="decimal" autocomplete="off" />
    </div>
    <div class="col-sm-6">
        <x-field :form="$form" name="dimensions" label="Dimensions" placeholder="Ex. 55 × 40 × 20 cm" :value="$product?->dimensions" maxlength="100" />
    </div>
</div>
<x-field :form="$form" name="description" type="textarea" label="Description" :value="$product?->description" maxlength="2000" />
