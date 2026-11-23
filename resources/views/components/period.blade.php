@props(['period'])
<label class="d-flex align-items-center gap-2">Du <input class="form-control w-auto" type="date" name="du" value="{{ $period->from }}"></label>
<label class="d-flex align-items-center gap-2">Au <input class="form-control w-auto" type="date" name="au" value="{{ $period->to }}"></label>
