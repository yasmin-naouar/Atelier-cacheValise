@php($money = fn ($amount) => str_replace("\u{202F}", "\u{00A0}", \App\Support\Money::format($amount)))
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <title>{{ $sale->number }}</title>
    <style>
        @page { margin: 22mm 18mm; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 10pt; color: #232c3d; }
        table { width: 100%; border-collapse: collapse; }
        td, th { vertical-align: top; text-align: left; }
        h1 { margin: 0; font-size: 20pt; color: #407d70; }
        .muted { color: #667080; }
        .right { text-align: right; }
        .box { margin: 18pt 0; padding: 10pt; border: 1pt solid #e6e2d6; }
        .lines th { padding: 7pt 5pt; background: #ecf3f0; font-size: 8.5pt; }
        .lines td { padding: 7pt 5pt; border-bottom: 1pt solid #e6e2d6; }
        .lines tr { page-break-inside: avoid; }
        .totals { width: 55%; margin: 14pt 0 0 45%; }
        .totals td { padding: 4pt 5pt; }
        .grand td { background: #ecf3f0; font-weight: bold; font-size: 11.5pt; }
        .void { margin: 10pt 0; padding: 8pt; border: 2pt solid #963f3e; color: #963f3e; text-align: center; font-weight: bold; }
    </style>
</head>
<body>
    <table><tr>
        <td>
            <strong style="font-size: 14pt">{{ $company['name'] }}</strong><br>
            <span class="muted">
                @foreach (['address' => '', 'phone' => 'Tél. ', 'email' => '', 'tax_id' => 'MF : '] as $key => $prefix)
                    @if ($company[$key]){{ $prefix }}{{ $company[$key] }}<br>@endif
                @endforeach
            </span>
        </td>
        <td class="right"><h1>FACTURE</h1><strong>{{ $sale->number }}</strong><br><span class="muted">Date : {{ $sale->sale_date->format('d/m/Y') }}</span></td>
    </tr></table>

    @if ($sale->cancelled_at)<div class="void">FACTURE ANNULÉE LE {{ $sale->cancelled_at->format('d/m/Y') }}</div>@endif

    <div class="box">
        <span class="muted">Client</span><br>
        <strong>{{ $sale->clientLabel() }}</strong>
        @if ($sale->client_address)<br>{{ $sale->client_address }}@endif
        @if ($sale->client_phone)<br>Tél. {{ $sale->client_phone }}@endif
    </div>

    <table class="lines">
        <thead><tr><th>Désignation</th><th class="right">Qté</th><th class="right">Prix unitaire</th><th class="right">Remise</th><th class="right">Total</th></tr></thead>
        <tbody>
            @foreach ($sale->lines as $line)
                <tr><td>{{ $line->label() }}<br><span class="muted" style="font-size: 8pt">{{ $line->lot->number }}</span></td><td class="right">{{ $line->quantity }}</td><td class="right">{{ $money($line->unit_price) }}</td><td class="right">{{ $money($line->discount) }}</td><td class="right">{{ $money($line->total) }}</td></tr>
            @endforeach
        </tbody>
    </table>

    <table class="totals">
        <tr><td>Sous-total</td><td class="right">{{ $money($sale->subtotal) }}</td></tr>
        <tr><td>Remises</td><td class="right">{{ $money($sale->discount_total) }}</td></tr>
        <tr class="grand"><td>Total à payer</td><td class="right">{{ $money($sale->total) }}</td></tr>
        @if ($sale->isValidated())
            <tr><td>Déjà réglé</td><td class="right">{{ $money($sale->paid()) }}</td></tr>
            <tr><td><strong>Reste à payer</strong></td><td class="right"><strong>{{ $money($sale->remaining()) }}</strong></td></tr>
        @endif
    </table>

    @if ($sale->notes)<p class="muted" style="margin-top: 20pt; white-space: pre-line">{{ $sale->notes }}</p>@endif
</body>
</html>
