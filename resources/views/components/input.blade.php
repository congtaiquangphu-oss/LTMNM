{{--
    <x-input> ô nhập có nhãn, tự giữ giá trị cũ khi form lỗi (old) và hiện lỗi ngay dưới ô (@error) · [TV1]
    VD: <x-input name="email" type="email" label="Email" required />
        <x-input name="password" type="password" label="Mật khẩu" bag="updatePassword" />
        <x-input name="note" type="textarea" label="Ghi chú" rows="3" />
    Thuộc tính khác (required, placeholder, autocomplete...) được chuyển thẳng vào thẻ input.
    bag: tên "túi lỗi" khi 1 trang có nhiều form; error: ép hiện 1 câu lỗi (dùng ở trang mẫu giao diện).
--}}
@props([
    'name',
    'label' => null,
    'type' => 'text',
    'value' => null,
    'bag' => 'default',
    'help' => null,
    'error' => null,
])

@php
    // Tên dạng mảng "variants[0][size]" có khóa lỗi và khóa old() dạng chấm "variants.0.size"
    $dotName = trim(str_replace(['[]', '[', ']'], ['', '.', ''], $name), '.');
    $id = $attributes->get('id') ?? 'field-'.str_replace('.', '-', $dotName);
    $message = $error ?? $errors->getBag($bag)->first($dotName);
    $hasError = filled($message);
    // Không bao giờ đổ lại mật khẩu vào ô input khi trang tải lại
    $currentValue = $type === 'password' ? null : old($dotName, $value);
    $describedBy = $hasError ? "{$id}-error" : ($help ? "{$id}-help" : null);

    $inputAttributes = $attributes
        ->except(['id'])
        ->class(['form-control', 'is-invalid' => $hasError])
        ->merge([
            'id' => $id,
            'name' => $name,
            'aria-invalid' => $hasError ? 'true' : null,
            'aria-describedby' => $describedBy,
        ]);
@endphp

<div class="field">
    @if ($label)
        <label for="{{ $id }}" class="form-label">
            {{ $label }}
            @if ($attributes->has('required'))
                <span class="field__required" aria-hidden="true">*</span>
            @endif
        </label>
    @endif

    @if ($type === 'textarea')
        <textarea {{ $inputAttributes }}>{{ $currentValue }}</textarea>
    @elseif ($type === 'password')
        <div class="field__password">
            <input type="password" {{ $inputAttributes }}>
            <button type="button" class="field__eye" data-toggle-password="{{ $id }}" aria-label="Hiện mật khẩu" aria-pressed="false">
                <i class="bi bi-eye" aria-hidden="true"></i>
            </button>
        </div>
    @else
        <input type="{{ $type }}" value="{{ $currentValue }}" {{ $inputAttributes }}>
    @endif

    @if ($hasError)
        <p id="{{ $id }}-error" class="field__error">{{ $message }}</p>
    @elseif ($help)
        <p id="{{ $id }}-help" class="field__help">{{ $help }}</p>
    @endif
</div>
