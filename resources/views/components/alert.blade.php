{{--
    <x-alert> hộp thông báo nằm cố định trong trang (khác toast tự biến mất) · [TV1]
    VD: <x-alert type="success">Đã lưu thay đổi.</x-alert>
        <x-alert type="error" dismissible>Không thể kết nối máy chủ.</x-alert>
    type: success | error | warning | info
--}}
@props([
    'type' => 'info',
    'dismissible' => false,
])

@php
    $icon = match ($type) {
        'success' => 'bi-check-circle',
        'error' => 'bi-exclamation-octagon',
        'warning' => 'bi-exclamation-triangle',
        default => 'bi-info-circle',
    };
@endphp

<div {{ $attributes->class(['bloom-alert', "bloom-alert--{$type}"]) }} role="{{ $type === 'error' ? 'alert' : 'status' }}">
    <i class="bi {{ $icon }} bloom-alert__icon" aria-hidden="true"></i>
    <div class="bloom-alert__body">{{ $slot }}</div>
    @if ($dismissible)
        <button type="button" class="bloom-alert__close" data-dismiss-alert aria-label="Đóng thông báo">
            <i class="bi bi-x-lg" aria-hidden="true"></i>
        </button>
    @endif
</div>
