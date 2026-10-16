{{--
    Khung chứa toast + chuyển flash message từ session sang JS. · [TV1]
    Controller gọi ->with('success' | 'error' | 'warning' | 'info', 'Nội dung') là app.js hiện toast tự tắt sau 3 giây.
    @json() mã hóa an toàn các ký tự < > & ' " nên nội dung không thể phá vỡ thẻ <script> (chống XSS).
--}}
<div class="toast-stack" data-toast-stack aria-live="polite" aria-atomic="false"></div>

@php
    $flashMessages = collect(['success', 'error', 'warning', 'info'])
        ->filter(fn (string $type): bool => session()->has($type))
        ->map(fn (string $type): array => ['type' => $type, 'message' => session($type)])
        ->values();
@endphp

@if ($flashMessages->isNotEmpty())
    <script type="application/json" id="flash-messages">@json($flashMessages)</script>
@endif
