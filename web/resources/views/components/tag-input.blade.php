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

    <p id="{{ $hintId }}" class="form-hint">用逗号或分号分隔，每个标签最多 80 字。</p>

    <noscript>
        <p class="form-hint">最多 12 个标签，请用逗号分隔。</p>
    </noscript>

    @error($name)
        <p id="{{ $errorId }}" class="form-error">{{ $message }}</p>
    @enderror
</div>
