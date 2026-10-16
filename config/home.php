<?php

/*
|--------------------------------------------------------------------------
| Nội dung trang chủ Bloomie · [TV2]
|--------------------------------------------------------------------------
| Ảnh: đặt file thật vào public/images/... đúng tên dưới đây là trang tự dùng ảnh thật
| (hàm brand_image), chưa có thì hiện ảnh picsum theo "seed".
| Lookbook: mỗi chấm hotspot trỏ tới slug sản phẩm; x, y là vị trí theo % chiều ngang, chiều dọc ảnh.
| Đổi ảnh thật thì chỉnh lại x, y cho chấm nằm đúng món đồ.
*/

return [

    'hero_slides' => [
        [
            'image' => 'images/hero/hero-1.jpg',
            'seed' => 'bloomie-hero-1',
            'caption' => 'Lụa satin · Thu Đông 2026',
        ],
        [
            'image' => 'images/hero/hero-2.jpg',
            'seed' => 'bloomie-hero-2',
            'caption' => 'Tweed dệt sợi kim tuyến',
        ],
        [
            'image' => 'images/hero/hero-3.jpg',
            'seed' => 'bloomie-hero-3',
            'caption' => 'Len mỏng cho ngày se lạnh',
        ],
    ],

    'lookbook' => [
        [
            'title' => 'Công sở dịu dàng',
            'caption' => 'Sơ mi lụa, chân váy bút chì và chiếc túi kẹp nách cho tuần làm việc nhẹ nhàng.',
            'image' => 'images/lookbook/look-1.jpg',
            'seed' => 'bloomie-look-1',
            'hotspots' => [
                ['product' => 'ao-so-mi-lua-co-no', 'x' => 46, 'y' => 30],
                ['product' => 'chan-vay-but-chi-xe-sau', 'x' => 52, 'y' => 66],
                ['product' => 'tui-kep-nach-da-mem', 'x' => 74, 'y' => 50],
            ],
        ],
        [
            'title' => 'Hẹn hò cuối tuần',
            'caption' => 'Đầm lụa hai dây cùng đôi khuyên ngọc trai, vừa đủ lấp lánh.',
            'image' => 'images/lookbook/look-2.jpg',
            'seed' => 'bloomie-look-2',
            'hotspots' => [
                ['product' => 'dam-lua-hai-day-dang-suong', 'x' => 50, 'y' => 52],
                ['product' => 'khuyen-tai-ngoc-trai-giot-nuoc', 'x' => 42, 'y' => 18],
            ],
        ],
        [
            'title' => 'Thu se lạnh',
            'caption' => 'Măng tô dáng dài khoác ngoài áo len cổ lọ và quần tây ống suông.',
            'image' => 'images/lookbook/look-3.jpg',
            'seed' => 'bloomie-look-3',
            'hotspots' => [
                ['product' => 'ao-mang-to-dang-dai-that-dai', 'x' => 34, 'y' => 44],
                ['product' => 'ao-len-co-lo-dang-om', 'x' => 52, 'y' => 24],
                ['product' => 'quan-tay-ong-suong-cap-cao', 'x' => 50, 'y' => 76],
            ],
        ],
        [
            'title' => 'Dạo phố ngọt ngào',
            'caption' => 'Đầm voan hoa nhí, kẹp nơ lụa và một buổi chiều không vội vã.',
            'image' => 'images/lookbook/look-4.jpg',
            'seed' => 'bloomie-look-4',
            'hotspots' => [
                ['product' => 'dam-voan-hoa-nhi-co-v', 'x' => 50, 'y' => 54],
                ['product' => 'kep-toc-no-lua-ban-lon', 'x' => 56, 'y' => 14],
            ],
        ],
    ],

    'instagram' => [
        ['image' => 'images/instagram/ig-1.jpg', 'seed' => 'bloomie-ig-1', 'handle' => '@lananh.ng'],
        ['image' => 'images/instagram/ig-2.jpg', 'seed' => 'bloomie-ig-2', 'handle' => '@thutrang.daily'],
        ['image' => 'images/instagram/ig-3.jpg', 'seed' => 'bloomie-ig-3', 'handle' => '@minhthu.wears'],
        ['image' => 'images/instagram/ig-4.jpg', 'seed' => 'bloomie-ig-4', 'handle' => '@khanhlinh'],
        ['image' => 'images/instagram/ig-5.jpg', 'seed' => 'bloomie-ig-5', 'handle' => '@hamy.style'],
        ['image' => 'images/instagram/ig-6.jpg', 'seed' => 'bloomie-ig-6', 'handle' => '@bloomie.vn'],
    ],

    // Từ khóa gợi ý hiện khi mở ô tìm kiếm mà chưa gõ gì
    'popular_searches' => ['Đầm lụa', 'Blazer', 'Chân váy xếp ly', 'Cardigan', 'Quần jeans', 'Pijama'],

];
