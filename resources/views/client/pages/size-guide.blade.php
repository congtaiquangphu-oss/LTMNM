{{--
    Trang Hướng dẫn chọn size: bảng số đo, cách đo, công cụ gợi ý size theo chiều cao và cân nặng · [TV2]
--}}
@extends('layouts.app')

@section('title', 'Hướng dẫn chọn size')
@section('meta_description', 'Bảng size Bloomie theo số đo vòng ngực, eo, mông, chiều cao, cân nặng. Cách tự đo tại nhà và công cụ gợi ý size nhanh.')

@push('scripts')
    <script>
        // Gợi ý size: tìm size đầu tiên có khoảng cân nặng chứa cân nặng của khách, rồi tăng 1 size nếu khách cao hơn khoảng chiều cao của size đó
        document.addEventListener('DOMContentLoaded', () => {
            const finder = document.querySelector('[data-size-finder]');

            if (!finder) {
                return;
            }

            const chart = JSON.parse(finder.dataset.chart).map((row) => {
                const [weightMin, weightMax] = row.weight.split('–').map((value) => parseFloat(value));
                const [heightMin, heightMax] = row.height.split('–').map((value) => parseFloat(value));
                return { size: row.size, weightMin, weightMax, heightMin, heightMax };
            });
            const result = finder.querySelector('[data-size-result]');

            const suggest = () => {
                const height = parseFloat(finder.querySelector('[name="height"]').value);
                const weight = parseFloat(finder.querySelector('[name="weight"]').value);

                if (!height || !weight) {
                    result.textContent = '';
                    return;
                }

                let index = chart.findIndex((row) => weight <= row.weightMax);

                if (index === -1) {
                    result.textContent = 'Số đo của bạn lớn hơn bảng size hiện có, bạn nhắn Bloomie để được tư vấn riêng nhé.';
                    return;
                }

                if (height > chart[index].heightMax && index < chart.length - 1) {
                    index += 1;
                }

                result.textContent = `Bloomie gợi ý bạn chọn size ${chart[index].size}.`;
            };

            finder.addEventListener('input', suggest);
        });
    </script>
@endpush

@section('content')
    <section class="page-section container-bloom">
        <x-breadcrumb :items="['Hướng dẫn chọn size' => null]" />

        <header class="page-header">
            <p class="eyebrow">Vừa vặn mới thật đẹp</p>
            <h1 class="page-title" data-split="load">Hướng dẫn <em>chọn size</em></h1>
            <p class="lead-text">Đo ba vòng theo hướng dẫn bên dưới rồi đối chiếu với bảng size. Nếu số đo nằm giữa hai size, bạn chọn size lớn hơn cho đồ ôm và size nhỏ hơn cho đồ dáng suông.</p>
        </header>

        <div class="size-guide">
            <div class="size-guide__table" data-reveal>
                @include('partials.size-table')
            </div>

            <aside class="bloom-card size-finder" data-size-finder data-chart='@json(collect($sizeChart)->map(fn ($row) => ['size' => $row['size'], 'height' => $row['height'], 'weight' => $row['weight']]))' data-reveal>
                <h2 class="card-title">Gợi ý size nhanh</h2>
                <p class="card-subtitle">Nhập chiều cao và cân nặng, Bloomie gợi ý size phù hợp với bạn.</p>
                <div class="form-grid">
                    <x-input name="height" type="number" label="Chiều cao (cm)" min="140" max="190" inputmode="numeric" placeholder="160" />
                    <x-input name="weight" type="number" label="Cân nặng (kg)" min="35" max="90" inputmode="numeric" placeholder="50" />
                </div>
                <p class="size-finder__result" data-size-result aria-live="polite"></p>
            </aside>
        </div>

        <section class="section measure-guide" aria-labelledby="measureTitle">
            <div class="section-head">
                <h2 id="measureTitle" class="section-head__title" data-split>Cách đo <em>tại nhà</em></h2>
            </div>
            <ol class="measure-steps" data-reveal-stagger>
                <li>
                    <span class="measure-steps__number">01</span>
                    <h3>Vòng ngực</h3>
                    <p>Đặt thước dây vòng qua phần đầy nhất của ngực, giữ thước song song với mặt đất và không kéo quá căng.</p>
                </li>
                <li>
                    <span class="measure-steps__number">02</span>
                    <h3>Vòng eo</h3>
                    <p>Đo quanh phần nhỏ nhất của eo, thường cao hơn rốn khoảng 2 đến 3 cm. Thở ra tự nhiên trước khi đọc số.</p>
                </li>
                <li>
                    <span class="measure-steps__number">03</span>
                    <h3>Vòng mông</h3>
                    <p>Đứng thẳng, hai chân khép, đo vòng qua phần đầy nhất của mông.</p>
                </li>
            </ol>
        </section>
    </section>
@endsection
