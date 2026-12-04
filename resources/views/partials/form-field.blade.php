@php
// Default attributes
$label = $label ?? '';
$id = $id ?? $name;
$type = $type ?? 'text';
$required = $required ?? false;
$disabled = $disabled ?? false;
$readonly = $readonly ?? false;
$value = $value ?? old($name);
$placeholder = $placeholder ?? '';
$help = $help ?? null;
$error = $error ?? $errors->first($name);
$classes = $classes ?? '';
$before = $before ?? null;
$after = $after ?? null;
$prepend = $prepend ?? null;
$append = $append ?? null;
@endphp

<div class="form-field {{ $error ? 'form-field--error' : '' }} {{ $classes }}">
    @if ($label)
        <label for="{{ $id }}" class="label">
            {{ $label }}
            @if ($required)
                <span class="text-danger" aria-hidden="true">*</span>
            @endif
        </label>
    @endif

    @if ($before)
        <div class="form-field__before">{{ $before }}</div>
    @endif

    <div class="form-field__control {{ $prepend || $append ? 'form-field__control--affixed' : '' }}">
        @if ($prepend)
            <span class="form-field__affix form-field__affix--prepend">{{ $prepend }}</span>
        @endif

        @switch($type)
            @case('select')
                <select id="{{ $id }}" name="{{ $name }}" class="input @error($name) input--error @enderror" {{ $required ? 'required' : '' }} {{ $disabled ? 'disabled' : '' }} {{ $readonly ? 'readonly' : '' }} {{ isset($multiple) ? 'multiple' : '' }}>
                    @if (isset($emptyOption))
                        <option value="">{{ $emptyOption }}</option>
                    @endif
                    @foreach ($options ?? [] as $value => $label)
                        <option value="{{ $value }}" {{ (old($name, $value) == $value) ? 'selected' : '' }}>
                            {{ $label }}
                        </option>
                    @endforeach
                </select>
                @break

            @case('textarea')
                <textarea id="{{ $id }}" name="{{ $name }}" class="input @error($name) input--error @enderror" {{ $required ? 'required' : '' }} {{ $disabled ? 'disabled' : '' }} {{ $readonly ? 'readonly' : '' }} placeholder="{{ $placeholder }}" rows="{{ $rows ?? 3 }}">{{ old($name, $value) }}</textarea>
                @break

            @case('checkbox')
                <label class="form-check">
                    <input type="checkbox" id="{{ $id }}" name="{{ $name }}" class="checkbox" value="{{ $checkboxValue ?? 1 }}" {{ old($name, $value) ? 'checked' : '' }} {{ $disabled ? 'disabled' : '' }} {{ $required ? 'required' : '' }}>
                    <span class="form-check__label">{{ $label }}</span>
                </label>
                @php $label = ''; @endphp
                @break

            @case('radio')
                <div class="form-check-group">
                    @foreach ($options ?? [] as $value => $label)
                        <label class="form-check">
                            <input type="radio" name="{{ $name }}" class="checkbox" value="{{ $value }}" {{ old($name, $value) == $value ? 'checked' : '' }} {{ $disabled ? 'disabled' : '' }} {{ $required ? 'required' : '' }}>
                            <span class="form-check__label">{{ $label }}</span>
                        </label>
                    @endforeach
                </div>
                @php $label = ''; @endphp
                @break

            @default
                <input type="{{ $type }}" id="{{ $id }}" name="{{ $name }}" class="input @error($name) input--error @enderror" {{ $required ? 'required' : '' }} {{ $disabled ? 'disabled' : '' }} {{ $readonly ? 'readonly' : '' }} value="{{ old($name, $value) }}" placeholder="{{ $placeholder }}" {{ isset($min) ? 'min="' . $min . '"' : '' }} {{ isset($max) ? 'max="' . $max . '"' : '' }} {{ isset($maxlength) ? 'maxlength="' . $maxlength . '"' : '' }} {{ isset($pattern) ? 'pattern="' . $pattern . '"' : '' }} {{ isset($autocomplete) ? 'autocomplete="' . $autocomplete . '"' : '' }}>
        @endswitch

        @if ($after)
            <span class="form-field__affix form-field__affix--append">{{ $after }}</span>
        @endif
    </div>

    @if ($error)
        <p class="text-danger text-sm mt-1" role="alert">{{ $error }}</p>
    @elseif ($help)
        <p class="text-sm text-muted mt-1">{{ $help }}</p>
    @endif
</div>