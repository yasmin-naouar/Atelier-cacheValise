<x-field :form="$form" name="name" label="Nom du fournisseur" placeholder="Saisir le nom" :value="$supplier?->name" required maxlength="150" />
<div class="row gx-3">
    <div class="col-sm-6"><x-field :form="$form" name="type" type="select" label="Type" placeholder="Choisir un type" :options="\App\Enums\ExpenseCategory::options()" :value="$supplier?->type->value" required /></div>
    <div class="col-sm-6"><x-field :form="$form" name="phone" type="tel" label="Téléphone" placeholder="+216 …" :value="$supplier?->phone" maxlength="30" /></div>
    <div class="col-sm-6"><x-field :form="$form" name="contact" label="Contact" :value="$supplier?->contact" maxlength="150" /></div>
    <div class="col-sm-6"><x-field :form="$form" name="city" label="Ville" :value="$supplier?->city" maxlength="100" /></div>
</div>
<x-field :form="$form" name="address" label="Adresse" :value="$supplier?->address" maxlength="255" />
