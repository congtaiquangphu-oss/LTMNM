{{--
    <x-breadcrumb :items="['Sản phẩm' => route('products.index'), 'Đầm dự tiệc' => null]" /> · [TV2]
    "Trang chủ" tự thêm ở đầu; mục cuối là trang hiện tại (không có link).
    Kèm dữ liệu cấu trúc BreadcrumbList (JSON-LD) để Google hiện đường dẫn đẹp trong kết quả tìm kiếm.
--}}
@props(['items' => []])

@php
    $crumbs = ['Trang chủ' => route('home'), ...$items];

    $structuredData = [
        '@context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => collect($crumbs)->keys()->map(fn (string $label, int $index): array => array_filter([
            '@type' => 'ListItem',
            'position' => $index + 1,
            'name' => $label,
            'item' => $crumbs[$label] ?? url()->current(),
        ]))->all(),
    ];
@endphp

<nav {{ $attributes->class(['breadcrumb-bloom']) }} aria-label="Đường dẫn">
    <ol>
        @foreach ($crumbs as $label => $url)
            <li>
                @if ($url && ! $loop->last)
                    <a href="{{ $url }}">{{ $label }}</a>
                @else
                    <span aria-current="page">{{ $label }}</span>
                @endif
            </li>
        @endforeach
    </ol>
</nav>
<script type="application/ld+json">@json($structuredData)</script>
