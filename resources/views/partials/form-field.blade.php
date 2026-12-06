@php
// Default attributes
$label = $label ?? '';
$fieldKey = str_ends_with($name, '[]') ? substr($name, 0, -2) : $name;
$id = $id ?? $fieldKey;
$type = $type ?? 'text';
$errorId = $id . '-error';
$helpId = $id . '-help';

// Resolve error early (supports explicit $error or auto from $errors bag)
$error = $error ?? (isset($errors) ? $errors->first($fieldKey) : null);
$help = $help ?? null;

$describedBy = $error ? $errorId : ($help ? $helpId : null);
$ariaDescribedBy = $describedBy ? 'aria-describedby="' . $describedBy . '"' : '';
$ariaInvalid = $error ? 'aria-invalid="true"' : '';
$required = $required ?? false;
$disabled = $disabled ?? false;
$readonly = $readonly ?? false;
$value = $value ?? old($fieldKey);
$placeholder = $placeholder ?? '';
$isOptionGroup = $type === 'checkbox' && ! empty($options ?? []);
$classes = $classes ?? '';
$before = $before ?? null;
$after = $after ?? null;
$prepend = $prepend ?? null;
$append = $append ?? null;
@endphp

<div class="form-field {{ $error ? 'form-field--error' : '' }} {{ $classes }}">
    @if ($label && $type !== 'checkbox')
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
                @php
                    $selectedValue = old($fieldKey, $value);
                @endphp
                <select id="{{ $id }}" name="{{ $name }}" class="input @error($name) input--error @enderror" {{ $required ? 'required' : '' }} {{ $disabled ? 'disabled' : '' }} {{ $readonly ? 'readonly' : '' }} {{ $ariaDescribedBy }} {{ $ariaInvalid }} {{ isset($multiple) ? 'multiple' : '' }}>
                    @if (isset($emptyOption))
                        <option value="">{{ $emptyOption }}</option>
                    @endif
                    @foreach ($options ?? [] as $optionValue => $optionLabel)
                        <option value="{{ $optionValue }}" @selected((string) $selectedValue === (string) $optionValue)>
                            {{ $optionLabel }}
                        </option>
                    @endforeach
                </select>
                @break

            @case('textarea')
                <textarea id="{{ $id }}" name="{{ $name }}" class="input @error($name) input--error @enderror" {{ $required ? 'required' : '' }} {{ $disabled ? 'disabled' : '' }} {{ $readonly ? 'readonly' : '' }} {{ $ariaDescribedBy }} {{ $ariaInvalid }} placeholder="{{ $placeholder }}" rows="{{ $rows ?? 3 }}">{{ old($name, $value) }}</textarea>
                @break

            @case('checkbox')
                @if ($isOptionGroup)
                    @php
                        $selectedValues = array_map('strval', (array) old($fieldKey, $value ?? []));
                    @endphp
                    <div class="form-check-group" role="group" aria-labelledby="{{ $id }}-label" @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif @if ($error) aria-invalid="true" @endif>
                        <div class="label" id="{{ $id }}-label">
                            {{ $label }}
                            @if ($required)
                                <span class="text-danger" aria-hidden="true">*</span>
                            @endif
                        </div>
                        <div class="form-check-group--grid">
                        @foreach ($options as $optionValue => $optionLabel)
                            <label class="form-check" for="{{ $id }}-{{ $loop->index }}">
                                <input
                                    type="checkbox"
                                    id="{{ $id }}-{{ $loop->index }}"
                                    name="{{ $name }}"
                                    value="{{ $optionValue }}"
                                    {{ in_array((string) $optionValue, $selectedValues, true) ? 'checked' : '' }}
                                    {{ $disabled ? 'disabled' : '' }}
                                >
                                <span class="form-check__label">{{ $optionLabel }}</span>
                            </label>
                        @endforeach
                        </div>
                    </div>
                @else
                    <label class="form-check">
                        <input type="checkbox" id="{{ $id }}" name="{{ $name }}" class="checkbox" value="{{ $checkboxValue ?? 1 }}" {{ old($fieldKey, $value) ? 'checked' : '' }} {{ $disabled ? 'disabled' : '' }} {{ $required ? 'required' : '' }} {{ $ariaDescribedBy }} {{ $ariaInvalid }}>
                        <span class="form-check__label">{{ $label }}</span>
                    </label>
                @endif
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
                <input type="{{ $type }}" id="{{ $id }}" name="{{ $name }}" class="input @error($name) input--error @enderror" {{ $required ? 'required' : '' }} {{ $disabled ? 'disabled' : '' }} {{ $readonly ? 'readonly' : '' }} {{ $ariaDescribedBy }} {{ $ariaInvalid }} value="{{ old($name, $value) }}" placeholder="{{ $placeholder }}" {{ isset($min) ? 'min="' . $min . '"' : '' }} {{ isset($max) ? 'max="' . $max . '"' : '' }} {{ isset($maxlength) ? 'maxlength="' . $maxlength . '"' : '' }} {{ isset($pattern) ? 'pattern="' . $pattern . '"' : '' }} {{ isset($autocomplete) ? 'autocomplete="' . $autocomplete . '"' : '' }}>
        @endswitch

        @if ($after)
            <span class="form-field__affix form-field__affix--append">{{ $after }}</span>
        @endif
    </div>

    @if ($error)
        <p id="{{ $errorId }}" class="text-danger text-sm mt-1" role="alert">{{ $error }}</p>
    @elseif ($help)
        <p id="{{ $helpId }}" class="text-sm text-muted mt-1">{{ $help }}</p>
    @endif
</div>