@php
    $moneyFieldId = $id;
    $moneyFieldName = $name;
    $moneyFieldLabel = $label;
    $moneyFieldValue = (string) ($value ?? '');
    $moneyFieldMin = (string) ($min ?? 0);
    $moneyFieldStep = (string) ($step ?? 1000);
    $moneyFieldRequired = (bool) ($required ?? false);
    $moneyFieldError = (string) ($error ?? '');
@endphp
<div
    class="admin-money-mount"
    data-admin-money-field
    data-field-id="{{ $moneyFieldId }}"
    data-name="{{ $moneyFieldName }}"
    data-label="{{ $moneyFieldLabel }}"
    data-value="{{ $moneyFieldValue }}"
    data-min="{{ $moneyFieldMin }}"
    data-step="{{ $moneyFieldStep }}"
    data-required="{{ $moneyFieldRequired ? 'true' : 'false' }}"
    data-error="{{ $moneyFieldError }}"
>
    <label class="admin-money-field-fallback" for="{{ $moneyFieldId }}">
        <span>{{ $moneyFieldLabel }}@if($moneyFieldRequired)<span class="admin-required-mark"> *</span>@endif</span>
        <span class="admin-money-control">
            <span aria-hidden="true">Rp</span>
            <input id="{{ $moneyFieldId }}" type="number" name="{{ $moneyFieldName }}" value="{{ $moneyFieldValue }}"
                   min="{{ $moneyFieldMin }}" step="{{ $moneyFieldStep }}" @required($moneyFieldRequired)>
        </span>
    </label>
    @if($moneyFieldError)<small class="admin-field-error">{{ $moneyFieldError }}</small>@endif
</div>
