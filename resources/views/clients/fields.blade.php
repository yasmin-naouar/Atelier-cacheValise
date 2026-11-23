<x-field :form="$form" name="name" label="Nom du client" placeholder="Saisir le nom" :value="$client?->name" required maxlength="150" />
<div class="row gx-3">
    <div class="col-sm-6"><x-field :form="$form" name="phone" type="tel" label="Téléphone" placeholder="+216 …" :value="$client?->phone" maxlength="30" /></div>
    <div class="col-sm-6"><x-field :form="$form" name="email" type="email" label="E-mail" :value="$client?->email" maxlength="255" /></div>
</div>
<x-field :form="$form" name="address" label="Adresse" :value="$client?->address" maxlength="255" />
