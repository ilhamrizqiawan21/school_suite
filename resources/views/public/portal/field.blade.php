{{-- Satu isian formulir Blade. name, label; pilihan: id, type, value, help, error, attrs (atribut tetap dari templat). --}}
@php
    $id ??= $name;
    $error ??= $errors->first($name);
    $described = implode(' ', array_filter([isset($help) ? $id.'-ket' : null, $error ? $id.'-galat' : null]));
@endphp
<div class="pt-field">
    <label for="{{ $id }}">{{ $label }}</label>
    @isset($help)<p class="pt-help" id="{{ $id }}-ket">{{ $help }}</p>@endisset
    @isset($options)
        <select id="{{ $id }}" name="{{ $name }}" @if ($described) aria-describedby="{{ $described }}" @endif @if ($error) aria-invalid="true" @endif {!! $attrs ?? '' !!}>
            <option value="" disabled @selected(($value ?? '') === '')>Pilih</option>
            @foreach ($options as $optionValue => $optionLabel)<option value="{{ $optionValue }}" @selected(($value ?? '') === $optionValue)>{{ $optionLabel }}</option>@endforeach
        </select>
    @else
        <input id="{{ $id }}" name="{{ $name }}" type="{{ $type ?? 'text' }}" value="{{ $value ?? '' }}" @if ($described) aria-describedby="{{ $described }}" @endif @if ($error) aria-invalid="true" @endif {!! $attrs ?? '' !!}>
    @endisset
    @if ($error)<p class="pt-error" id="{{ $id }}-galat">{{ $error }}</p>@endif
</div>
