@props([
    'name' => 'tags',
    'value' => null,
    'label' => '标签（可选）',
])

@php
    $hintId = $name.'-hint';
    $errorId = $name.'-server-error';

    if (is_array($value)) {
        $tagValues = array_values($value);
        $fallbackValue = implode(', ', $value);
        $encodedTagValues = json_encode($tagValues, JSON_UNESCAPED_UNICODE);
    } else {
        $tagValues = null;
        $fallbackValue = (string) $value;
        $encodedTagValues = null;
    }
@endphp

<div>
    <label for="{{ $name }}" class="form-label">{{ $label }}</label>

    <input
        type="text"
        id="{{ $name }}"
        name="{{ $name }}"
        value="{{ $fallbackValue }}"
        maxlength="1024"
        data-tag-input
        @if ($tagValues !== null)
            data-tag-values="{{ $encodedTagValues }}"
        @endif
        aria-describedby="{{ $hintId }}{{ $errors->has($name) ? ' '.$errorId : '' }}"
        {{ $attributes->merge(['class' => 'form-input']) }}
    >

    <p id="{{ $hintId }}" class="form-hint">回车添加，支持中文逗号；最多12个，每个80字。</p>

    @error($name)
        <p id="{{ $errorId }}" class="form-error">{{ $message }}</p>
    @enderror
</div>
