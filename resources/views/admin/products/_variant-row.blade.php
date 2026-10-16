{{--
    Một dòng biến thể trong form sản phẩm · [TV4]
    Biến: $index (số thứ tự, hoặc chữ __INDEX__ trong thẻ template để admin.js thay khi bấm "Thêm biến thể"),
    $row (mảng id, size, color, color_hex, sku, stock).
--}}
@php
    $name = fn (string $field): string => "variants[{$index}][{$field}]";
    $error = fn (string $field): ?string => is_int($index) ? $errors->first("variants.{$index}.{$field}") : null;
@endphp

<tr class="variant-row" data-variant-row>
    <td>
        <input type="hidden" name="{{ $name('id') }}" value="{{ $row['id'] ?? '' }}">
        <select name="{{ $name('size') }}" @class(['form-select', 'form-select-sm', 'is-invalid' => $error('size')]) aria-label="Size">
            @foreach (\App\Models\ProductVariant::SIZES as $size)
                <option value="{{ $size }}" @selected(($row['size'] ?? 'M') === $size)>{{ $size }}</option>
            @endforeach
        </select>
    </td>
    <td>
        <input type="text" name="{{ $name('color') }}" value="{{ $row['color'] ?? '' }}" @class(['form-control', 'form-control-sm', 'is-invalid' => $error('color')]) maxlength="50" placeholder="VD Hồng phấn" aria-label="Tên màu">
        @if ($message = $error('color'))
            <p class="field__error">{{ $message }}</p>
        @endif
    </td>
    <td>
        <input type="color" name="{{ $name('color_hex') }}" value="{{ strtolower($row['color_hex'] ?? '#f4c2c2') }}" class="form-control form-control-color" aria-label="Mã màu">
    </td>
    <td>
        <input type="text" name="{{ $name('sku') }}" value="{{ $row['sku'] ?? '' }}" @class(['form-control', 'form-control-sm', 'is-invalid' => $error('sku')]) maxlength="50" placeholder="Tự tạo nếu để trống" aria-label="Mã SKU">
        @if ($message = $error('sku'))
            <p class="field__error">{{ $message }}</p>
        @endif
    </td>
    <td>
        <input type="number" name="{{ $name('stock') }}" value="{{ $row['stock'] ?? 0 }}" min="0" max="100000" @class(['form-control', 'form-control-sm', 'is-invalid' => $error('stock')]) aria-label="Tồn kho">
        @if ($message = $error('stock'))
            <p class="field__error">{{ $message }}</p>
        @endif
    </td>
    <td class="text-end">
        <button type="button" class="admin-icon-btn admin-icon-btn--danger" data-variant-remove aria-label="Xóa dòng biến thể" title="Xóa dòng">
            <i class="bi bi-x-lg" aria-hidden="true"></i>
        </button>
    </td>
</tr>
