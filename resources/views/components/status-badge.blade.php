{{--
    <x-status-badge> nhãn trạng thái đơn hàng, nhận thẳng enum OrderStatus · [TV3]
    VD: <x-status-badge :status="$order->status" />
    Nhãn tiếng Việt lấy từ OrderStatus::label(), màu lấy từ OrderStatus::badgeClass() (CSS mục 07).
--}}
@props(['status'])

<span {{ $attributes->class(['status-badge', $status->badgeClass()]) }}>
    <span class="status-badge__dot" aria-hidden="true"></span>{{ $status->label() }}
</span>
