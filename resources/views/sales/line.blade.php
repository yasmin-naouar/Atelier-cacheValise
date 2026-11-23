@php($field = fn (string $name) => "lines.$i.$name")
@php($error = fn (string $name) => $errors->first($field($name)))
<div class="sale-line" data-line>
    <div class="sale-line-lot">
        <label class="form-label" for="lines-{{ $i }}-lot_id">Lot</label>
        <select id="lines-{{ $i }}-lot_id" name="lines[{{ $i }}][lot_id]" required @class(['form-select', 'is-invalid' => $error('lot_id')]) data-lot>
            <option value="">Choisir un lot</option>
            @foreach ($lots as $lot)
                <option value="{{ $lot->id }}" data-price="{{ \App\Support\Money::input($lot->product->suggested_price) }}" data-remaining="{{ $lot->remainingQuantity() }}" @selected((string) ($line['lot_id'] ?? '') === (string) $lot->id)>{{ $lot->number }} · {{ $lot->product->reference }} {{ $lot->product->name }}</option>
            @endforeach
        </select>
        <div class="invalid-feedback">{{ $error('lot_id') }}</div>
        <div class="form-text" data-stock></div>
    </div>
    <div>
        <label class="form-label" for="lines-{{ $i }}-quantity">Quantité</label>
        <input id="lines-{{ $i }}-quantity" name="lines[{{ $i }}][quantity]" type="number" min="1" max="100000" step="1" required value="{{ $line['quantity'] ?? '' }}" @class(['form-control', 'is-invalid' => $error('quantity')]) data-quantity>
        <div class="invalid-feedback">{{ $error('quantity') }}</div>
    </div>
    <div>
        <label class="form-label" for="lines-{{ $i }}-unit_price">Prix unitaire (DT)</label>
        <input id="lines-{{ $i }}-unit_price" name="lines[{{ $i }}][unit_price]" inputmode="decimal" autocomplete="off" required value="{{ $line['unit_price'] ?? '' }}" @class(['form-control', 'is-invalid' => $error('unit_price')]) data-price-input>
        <div class="invalid-feedback">{{ $error('unit_price') }}</div>
    </div>
    <div>
        <label class="form-label" for="lines-{{ $i }}-discount">Remise (DT)</label>
        <input id="lines-{{ $i }}-discount" name="lines[{{ $i }}][discount]" inputmode="decimal" autocomplete="off" placeholder="0,000" value="{{ $line['discount'] ?? '' }}" @class(['form-control', 'is-invalid' => $error('discount')]) data-discount>
        <div class="invalid-feedback">{{ $error('discount') }}</div>
    </div>
    <div class="sale-line-total">
        <span class="form-label d-block">Total</span>
        <output data-line-total>—</output>
        <button class="btn btn-sm btn-outline-soft" type="button" data-remove aria-label="Retirer cette ligne"><i class="bi bi-trash" aria-hidden="true"></i></button>
    </div>
</div>
