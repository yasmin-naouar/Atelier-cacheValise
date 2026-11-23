{{-- Payment form and cancellations, shared by charges and sales. --}}
@if ($payable->isDue())
    <x-form-modal id="payment-create" title="Enregistrer un {{ $word }}" eyebrow="{{ $payable->number }}" subtitle="Reste à payer : {{ \App\Support\Money::format($payable->remaining()) }} · Caisse : {{ \App\Support\Money::format($balance) }}" :action="$payUrl">
        <input type="hidden" name="idempotency_key" value="{{ \Illuminate\Support\Str::uuid() }}">
        <div class="row gx-3">
            <div class="col-sm-6"><x-field form="payment-create" name="amount" label="Montant (DT)" :value="\App\Support\Money::input($payable->remaining())" required inputmode="decimal" autocomplete="off" /></div>
            <div class="col-sm-6"><x-field form="payment-create" name="payment_date" type="date" label="Date" :value="now()->format('Y-m-d')" max="{{ now()->format('Y-m-d') }}" required /></div>
            <div class="col-sm-6"><x-field form="payment-create" name="method" type="select" label="Mode de paiement" placeholder="Choisir" :options="\App\Enums\PaymentMethod::options()" help="Seules les espèces modifient la caisse." required /></div>
            <div class="col-sm-6"><x-field form="payment-create" name="reference" label="Référence" placeholder="N° de chèque, virement…" maxlength="100" /></div>
        </div>
    </x-form-modal>
@endif
@foreach ($payments->whereNull('cancelled_at') as $payment)
    <x-form-modal id="payment-{{ $payment->id }}" title="Annuler le {{ $word }} de {{ \App\Support\Money::format($payment->amount) }}" subtitle="{{ $payment->method === \App\Enums\PaymentMethod::Cash ? 'Une contre-écriture sera ajoutée au journal de caisse.' : 'La caisse n’est pas concernée.' }}" :action="route($cancelRoute, [$payable, $payment])" submit="Annuler le {{ $word }}" tone="danger">
        <x-field form="payment-{{ $payment->id }}" name="reason" type="textarea" label="Motif" required minlength="3" maxlength="500" />
    </x-form-modal>
@endforeach
