<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Database\Seeders\Support\SeedImage;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ProductSeeder extends Seeder
{
    /**
     * Bảng màu dùng chung: tên màu hiển thị => mã hex để vẽ chấm màu trên thẻ sản phẩm.
     *
     * @var array<string, string>
     */
    private const COLORS = [
        'Trắng' => '#FFFFFF',
        'Kem' => '#F3E9DC',
        'Be' => '#E3D3BC',
        'Hồng phấn' => '#F6CFDD',
        'Đỏ rượu' => '#7B2D3B',
        'Đen' => '#1F1A1C',
        'Xám' => '#A7A3A6',
        'Nâu' => '#8A6A55',
        'Xanh baby' => '#BFD7EA',
        'Xanh navy' => '#2C3A57',
        'Xanh jean' => '#5E7A99',
        'Xanh jean nhạt' => '#9DB4CC',
        'Xanh sage' => '#A9C2AB',
        'Vàng bơ' => '#F3E3A1',
        'Tím lavender' => '#CDB9E0',
        'Vàng champagne' => '#E5C88F',
        'Bạc' => '#C9CCD1',
    ];

    /**
     * 40 sản phẩm mẫu. category là slug danh mục CON; new = hàng mới về (tạo trong 20 ngày gần đây).
     *
     * @var list<array{name: string, category: string, price: int, sale: int|null, sizes: list<string>, colors: list<string>, featured: bool, new: bool, description: string, material: string}>
     */
    private const CATALOG = [
        // ---------------- Áo ----------------
        [
            'name' => 'Áo sơ mi lụa cổ nơ', 'category' => 'ao-so-mi', 'price' => 459000, 'sale' => null,
            'sizes' => ['S', 'M', 'L'], 'colors' => ['Trắng', 'Hồng phấn', 'Đen'], 'featured' => true, 'new' => false,
            'description' => 'Chiếc sơ mi lụa mềm rủ với nơ buộc ở cổ, điểm nhấn nữ tính cho những ngày đi làm. Phom suông nhẹ, dễ sơ vin cùng chân váy bút chì hay quần tây ống suông. Có thể tháo nơ để biến tấu thành cổ V thanh lịch.',
            'material' => 'Lụa satin (95% polyester, 5% spandex), mặt vải bóng nhẹ, ít nhăn. Giặt tay với nước lạnh, không vắt mạnh; phơi trong bóng râm; ủi mặt trái ở nhiệt độ thấp.',
        ],
        [
            'name' => 'Áo sơ mi linen tay lỡ', 'category' => 'ao-so-mi', 'price' => 389000, 'sale' => 299000,
            'sizes' => ['S', 'M', 'L', 'XL'], 'colors' => ['Trắng', 'Be', 'Xanh baby'], 'featured' => false, 'new' => false,
            'description' => 'Sơ mi linen thoáng mát với tay lỡ và phom rộng vừa phải, mặc một mình hay khoác ngoài áo hai dây đều xinh. Cúc gỗ tông trầm tạo cảm giác mộc mạc, gần gũi.',
            'material' => 'Linen pha (55% linen, 45% cotton), thấm hút tốt, càng giặt càng mềm. Giặt máy chế độ nhẹ ở 30°C; không dùng thuốc tẩy; ủi khi vải còn hơi ẩm.',
        ],
        [
            'name' => 'Áo thun cotton cổ tròn basic', 'category' => 'ao-thun', 'price' => 199000, 'sale' => null,
            'sizes' => ['S', 'M', 'L', 'XL'], 'colors' => ['Trắng', 'Đen', 'Hồng phấn', 'Be'], 'featured' => false, 'new' => false,
            'description' => 'Món đồ cơ bản không thể thiếu: áo thun cotton dày dặn, cổ tròn bo gọn, form vừa vặn không bó. Dễ phối với jeans, chân váy hay khoác cùng blazer cho ngày bận rộn.',
            'material' => '100% cotton 2 chiều, định lượng 220gsm, ít xù lông. Giặt máy với nước lạnh, lộn trái khi giặt; không sấy ở nhiệt độ cao.',
        ],
        [
            'name' => 'Áo baby tee in chữ Bloomie', 'category' => 'ao-thun', 'price' => 229000, 'sale' => 179000,
            'sizes' => ['S', 'M', 'L'], 'colors' => ['Trắng', 'Hồng phấn'], 'featured' => false, 'new' => false,
            'description' => 'Baby tee dáng ôm ngắn ngang eo với dòng chữ Bloomie in nổi trước ngực, trẻ trung mà vẫn tinh tế. Hợp phối cùng quần ống rộng lưng cao hoặc chân váy xếp ly.',
            'material' => 'Cotton pha spandex (95/5), co giãn 4 chiều, ôm dáng mà không gò bó. Giặt tay hoặc giặt máy trong túi lưới; không ủi trực tiếp lên hình in.',
        ],
        [
            'name' => 'Áo kiểu tay phồng cổ vuông', 'category' => 'ao-kieu', 'price' => 429000, 'sale' => null,
            'sizes' => ['S', 'M', 'L'], 'colors' => ['Trắng', 'Vàng bơ'], 'featured' => true, 'new' => false,
            'description' => 'Áo kiểu cổ vuông khoe xương quai xanh, tay phồng nhẹ bo chun ở cổ tay mang hơi hướng cổ điển. Thân áo có đường chiết ly giúp dáng người trông thon gọn hơn.',
            'material' => 'Vải đũi xốp (70% cotton, 30% polyester), nhẹ và đứng phom. Giặt tay nhẹ nhàng; phơi bằng móc để giữ phom tay áo.',
        ],
        [
            'name' => 'Áo croptop tweed viền ngọc trai', 'category' => 'ao-kieu', 'price' => 489000, 'sale' => 359000,
            'sizes' => ['S', 'M', 'L'], 'colors' => ['Hồng phấn', 'Kem'], 'featured' => false, 'new' => false,
            'description' => 'Croptop vải tweed dệt sợi ánh kim, viền cổ đính hạt ngọc trai nhân tạo đúng tinh thần tiểu thư. Phối cùng chân váy cùng chất liệu thành set dự tiệc, hoặc cùng jeans cho buổi hẹn cuối tuần.',
            'material' => 'Tweed dệt (60% polyester, 30% acrylic, 10% sợi kim tuyến), lót lụa mềm bên trong. Giặt khô hoặc giặt tay nhẹ; không vắt, không giặt máy.',
        ],
        [
            'name' => 'Áo len cổ lọ dáng ôm', 'category' => 'ao-len', 'price' => 459000, 'sale' => null,
            'sizes' => ['S', 'M', 'L'], 'colors' => ['Kem', 'Nâu', 'Đen'], 'featured' => false, 'new' => true,
            'description' => 'Áo len cổ lọ ôm vừa vặn, giữ ấm cổ trong những ngày se lạnh mà vẫn đủ mỏng để khoác thêm blazer. Sợi len mịn, không gây ngứa, gam màu trung tính dễ phối.',
            'material' => 'Len pha (50% viscose, 30% nylon, 20% len lông cừu). Giặt tay với nước lạnh và dầu gội; phơi phẳng trên khăn để áo không bị giãn.',
        ],
        // ---------------- Váy/Đầm ----------------
        [
            'name' => 'Đầm lụa hai dây dáng suông', 'category' => 'dam-du-tiec', 'price' => 690000, 'sale' => 549000,
            'sizes' => ['S', 'M', 'L'], 'colors' => ['Hồng phấn', 'Đen', 'Kem'], 'featured' => true, 'new' => false,
            'description' => 'Đầm lụa hai dây buông rủ theo đường cong cơ thể, dây vai mảnh điều chỉnh được độ dài. Chỉ cần thêm đôi sandal quai mảnh và khuyên tai ngọc trai là sẵn sàng cho bữa tối lãng mạn.',
            'material' => 'Lụa satin cao cấp (100% polyester), có lớp lót mỏng chống xuyên thấu. Giặt tay nhẹ với nước lạnh; ủi hơi nước ở nhiệt độ thấp.',
        ],
        [
            'name' => 'Đầm xòe trễ vai đính nơ', 'category' => 'dam-du-tiec', 'price' => 650000, 'sale' => 459000,
            'sizes' => ['S', 'M', 'L'], 'colors' => ['Đỏ rượu', 'Hồng phấn'], 'featured' => false, 'new' => false,
            'description' => 'Thiết kế trễ vai tôn bờ vai thon, chân váy xòe nhẹ dài qua gối, nơ to đính sau lưng làm điểm nhấn. Lựa chọn ăn ảnh cho tiệc cưới, sinh nhật hay buổi hẹn đặc biệt.',
            'material' => 'Vải tafta (100% polyester) đứng dáng, có lót. Giặt tay hoặc giặt khô; ủi mặt trái ở nhiệt độ trung bình.',
        ],
        [
            'name' => 'Đầm công sở cổ sơ mi thắt eo', 'category' => 'dam-cong-so', 'price' => 559000, 'sale' => null,
            'sizes' => ['S', 'M', 'L', 'XL'], 'colors' => ['Be', 'Đen', 'Xanh navy'], 'featured' => false, 'new' => false,
            'description' => 'Đầm cổ sơ mi kèm đai cùng màu thắt eo, chân váy chữ A dài ngang bắp chân, chỉn chu cho môi trường công sở. Hai túi bên hông tiện lợi, vừa chiếc điện thoại.',
            'material' => 'Vải tuyết mưa (polyester pha spandex) ít nhăn, giữ phom tốt. Giặt máy chế độ nhẹ; phơi ngay sau khi giặt để hạn chế nếp gấp.',
        ],
        [
            'name' => 'Đầm suông tweed cổ tròn', 'category' => 'dam-cong-so', 'price' => 790000, 'sale' => null,
            'sizes' => ['S', 'M', 'L'], 'colors' => ['Kem', 'Hồng phấn'], 'featured' => true, 'new' => true,
            'description' => 'Đầm suông vải tweed cổ tròn, viền tua rua ở gấu và tay áo mang tinh thần thanh lịch kiểu Pháp cho mùa thu. Phom suông che khéo vòng hai, mặc đi làm hay đi tiệc đều hợp.',
            'material' => 'Tweed dệt (65% polyester, 35% acrylic), lót lụa toàn thân. Giặt khô hoặc giặt tay nhẹ; bảo quản bằng móc treo.',
        ],
        [
            'name' => 'Đầm voan hoa nhí cổ V', 'category' => 'dam-dao-pho', 'price' => 590000, 'sale' => null,
            'sizes' => ['S', 'M', 'L'], 'colors' => ['Hồng phấn', 'Xanh baby'], 'featured' => true, 'new' => false,
            'description' => 'Đầm voan họa tiết hoa nhí nhẹ như gió, cổ V cài cúc và chân váy hai tầng bay bổng. Hợp cho những chuyến dạo phố, đi biển hay buổi chụp ảnh cuối tuần.',
            'material' => 'Voan chiffon (100% polyester) có lót, nhẹ và nhanh khô. Giặt tay với nước lạnh; không vắt mạnh để giữ độ bồng.',
        ],
        [
            'name' => 'Đầm babydoll tay bồng', 'category' => 'dam-dao-pho', 'price' => 489000, 'sale' => 389000,
            'sizes' => ['S', 'M', 'L'], 'colors' => ['Trắng', 'Vàng bơ', 'Hồng phấn'], 'featured' => false, 'new' => false,
            'description' => 'Đầm babydoll dáng ngắn, tay bồng và cổ vuông mang lại vẻ ngọt ngào, trẻ trung. Phần thân trên chiết ly, chân váy xòe che khéo vòng hông.',
            'material' => 'Cotton poplin (100% cotton), thoáng mát, mặc dễ chịu cả ngày. Giặt máy chế độ nhẹ; ủi ở nhiệt độ trung bình.',
        ],
        [
            'name' => 'Đầm maxi linen cổ vuông', 'category' => 'dam-maxi', 'price' => 620000, 'sale' => null,
            'sizes' => ['S', 'M', 'L'], 'colors' => ['Trắng', 'Xanh sage'], 'featured' => false, 'new' => false,
            'description' => 'Đầm maxi dài chấm mắt cá, cổ vuông và dây buộc sau lưng điều chỉnh độ ôm. Chất linen mộc mạc, thoáng mát, người bạn đồng hành của những kỳ nghỉ hè.',
            'material' => 'Linen pha (55% linen, 45% viscose), mềm rủ hơn linen thường. Giặt máy ở 30°C; ủi khi vải còn ẩm.',
        ],
        // ---------------- Quần ----------------
        [
            'name' => 'Quần jeans ống rộng lưng cao', 'category' => 'quan-jeans', 'price' => 529000, 'sale' => null,
            'sizes' => ['S', 'M', 'L', 'XL'], 'colors' => ['Xanh jean', 'Xanh jean nhạt'], 'featured' => true, 'new' => false,
            'description' => 'Quần jeans ống rộng cạp cao giúp kéo dài đôi chân, phom đứng không bai giãn. Kết hợp với áo croptop hay sơ mi sơ vin để có tổng thể cân đối.',
            'material' => 'Denim cotton (98% cotton, 2% spandex), wash màu nhẹ. Giặt lộn trái với nước lạnh, không dùng thuốc tẩy để giữ màu.',
        ],
        [
            'name' => 'Quần jeans ống loe tôn dáng', 'category' => 'quan-jeans', 'price' => 549000, 'sale' => 429000,
            'sizes' => ['S', 'M', 'L'], 'colors' => ['Xanh jean', 'Đen'], 'featured' => false, 'new' => false,
            'description' => 'Ống loe nhẹ từ gối xuống giúp đôi chân trông dài và thẳng hơn, đặc biệt khi đi cùng giày cao gót. Lưng cao vừa phải, ôm gọn vòng eo.',
            'material' => 'Denim co giãn (92% cotton, 6% polyester, 2% spandex). Giặt lộn trái với nước lạnh; phơi trong bóng râm.',
        ],
        [
            'name' => 'Quần tây ống suông cạp cao', 'category' => 'quan-tay', 'price' => 459000, 'sale' => null,
            'sizes' => ['S', 'M', 'L', 'XL'], 'colors' => ['Be', 'Đen', 'Xám'], 'featured' => false, 'new' => false,
            'description' => 'Quần tây ống suông, cạp cao có ly trước, món đồ không thể thiếu trong tủ đồ công sở. Đường may sắc sảo, đứng phom, phối cùng sơ mi lụa hay áo len đều thanh lịch.',
            'material' => 'Vải tuyết mưa (75% polyester, 22% rayon, 3% spandex), ít nhăn. Giặt máy chế độ nhẹ; ủi theo nếp ly.',
        ],
        [
            'name' => 'Quần culottes xếp ly', 'category' => 'quan-tay', 'price' => 429000, 'sale' => null,
            'sizes' => ['S', 'M', 'L'], 'colors' => ['Kem', 'Nâu'], 'featured' => false, 'new' => false,
            'description' => 'Quần culottes dài qua gối, xếp ly mềm mại như một chiếc chân váy khi bước đi. Cạp chun phía sau thoải mái, phía trước phẳng gọn.',
            'material' => 'Vải lụa mango (100% polyester), mềm rủ, ít bám bụi. Giặt tay hoặc giặt máy trong túi lưới; ủi nhẹ để giữ nếp ly.',
        ],
        [
            'name' => 'Quần short linen cạp chun', 'category' => 'quan-short', 'price' => 299000, 'sale' => 239000,
            'sizes' => ['S', 'M', 'L'], 'colors' => ['Trắng', 'Be', 'Hồng phấn'], 'featured' => false, 'new' => false,
            'description' => 'Quần short linen cạp chun có dây rút, ống rộng thoáng mát cho những ngày nắng nóng. Dễ phối cùng áo thun basic hoặc sơ mi linen cùng tông.',
            'material' => 'Linen pha (55% linen, 45% cotton). Giặt máy ở 30°C; không sấy nóng để tránh co rút.',
        ],
        // ---------------- Chân váy ----------------
        [
            'name' => 'Chân váy xếp ly dáng midi', 'category' => 'chan-vay-midi', 'price' => 459000, 'sale' => null,
            'sizes' => ['S', 'M', 'L'], 'colors' => ['Hồng phấn', 'Kem', 'Đen'], 'featured' => true, 'new' => false,
            'description' => 'Chân váy xếp ly dài qua bắp chân, mỗi bước đi là một chuyển động mềm mại. Cạp liền bản to tôn eo, phối cùng áo len mỏng hay sơ mi đều đẹp.',
            'material' => 'Vải lụa xếp ly định hình (100% polyester), có lót. Giặt tay với nước lạnh; treo khô để giữ nếp ly, không ủi trực tiếp.',
        ],
        [
            'name' => 'Chân váy lụa satin xếp nếp', 'category' => 'chan-vay-midi', 'price' => 489000, 'sale' => 389000,
            'sizes' => ['S', 'M', 'L'], 'colors' => ['Kem', 'Hồng phấn'], 'featured' => false, 'new' => false,
            'description' => 'Chân váy satin bóng nhẹ với các nếp xếp tự nhiên ở cạp, dáng midi thanh lịch. Đi cùng áo len cổ lọ cho mùa thu hoặc áo hai dây cho tiệc tối.',
            'material' => 'Lụa satin (97% polyester, 3% spandex). Giặt tay nhẹ; ủi mặt trái ở nhiệt độ thấp.',
        ],
        [
            'name' => 'Chân váy bút chì xẻ sau', 'category' => 'chan-vay-midi', 'price' => 399000, 'sale' => null,
            'sizes' => ['S', 'M', 'L', 'XL'], 'colors' => ['Đen', 'Be'], 'featured' => false, 'new' => false,
            'description' => 'Chân váy bút chì ôm sát tôn đường cong, đường xẻ sau giúp di chuyển dễ dàng. Thiết kế tối giản, hợp môi trường công sở và những buổi gặp đối tác.',
            'material' => 'Vải tuyết mưa co giãn (polyester pha spandex), có lót. Giặt máy chế độ nhẹ; ủi ở nhiệt độ trung bình.',
        ],
        [
            'name' => 'Chân váy chữ A vải tweed', 'category' => 'chan-vay-ngan', 'price' => 429000, 'sale' => null,
            'sizes' => ['S', 'M', 'L'], 'colors' => ['Hồng phấn', 'Kem'], 'featured' => false, 'new' => true,
            'description' => 'Chân váy chữ A ngắn trên gối bằng vải tweed dệt sợi màu, viền tua rua ở gấu. Phối cùng croptop tweed thành set hoàn chỉnh hoặc cùng áo len cho ngày thu.',
            'material' => 'Tweed dệt (60% polyester, 40% acrylic), lót trong mềm. Giặt khô hoặc giặt tay nhẹ; không giặt máy.',
        ],
        [
            'name' => 'Chân váy jeans ngắn cạp cao', 'category' => 'chan-vay-ngan', 'price' => 349000, 'sale' => null,
            'sizes' => ['S', 'M', 'L'], 'colors' => ['Xanh jean', 'Trắng'], 'featured' => false, 'new' => false,
            'description' => 'Chân váy jeans dáng chữ A ngắn, cạp cao và gấu tua nhẹ đậm chất năng động. Có quần bảo hộ bên trong, thoải mái vận động cả ngày.',
            'material' => 'Denim cotton (100% cotton). Giặt lộn trái với nước lạnh; lần đầu nên giặt riêng.',
        ],
        // ---------------- Set đồ ----------------
        [
            'name' => 'Set vest blazer và chân váy', 'category' => 'set-cong-so', 'price' => 1190000, 'sale' => 950000,
            'sizes' => ['S', 'M', 'L'], 'colors' => ['Be', 'Hồng phấn'], 'featured' => true, 'new' => false,
            'description' => 'Set blazer dáng ngắn và chân váy bút chì cùng chất liệu, chỉn chu cho buổi phỏng vấn, thuyết trình hay sự kiện quan trọng. Có thể tách rời từng món để phối cùng đồ khác.',
            'material' => 'Vải tuyết mưa cao cấp (polyester pha viscose), áo có lót lụa và đệm vai mỏng. Giặt khô để giữ phom vest; ủi hơi nước.',
        ],
        [
            'name' => 'Set croptop và quần ống rộng linen', 'category' => 'set-dao-pho', 'price' => 690000, 'sale' => null,
            'sizes' => ['S', 'M', 'L'], 'colors' => ['Kem', 'Xanh sage'], 'featured' => false, 'new' => false,
            'description' => 'Set áo croptop cổ vuông và quần ống rộng linen cạp chun, thoải mái mà vẫn chỉn chu cho ngày dạo phố. Mỗi món đều dễ phối riêng với đồ có sẵn trong tủ.',
            'material' => 'Linen pha (55% linen, 45% cotton). Giặt máy ở 30°C; ủi khi vải còn ẩm.',
        ],
        [
            'name' => 'Set len tăm cardigan và chân váy', 'category' => 'set-dao-pho', 'price' => 790000, 'sale' => null,
            'sizes' => ['S', 'M', 'L'], 'colors' => ['Hồng phấn', 'Kem'], 'featured' => false, 'new' => true,
            'description' => 'Set cardigan len tăm cúc bọc và chân váy midi ôm cùng tông màu, ấm áp và nữ tính cho mùa thu đông. Mặc cả set hoặc tách cardigan khoác ngoài váy hai dây.',
            'material' => 'Len tăm (70% viscose, 30% nylon), co giãn tốt. Giặt tay với nước lạnh; phơi phẳng để không giãn.',
        ],
        [
            'name' => 'Set sơ mi lụa và quần tây', 'category' => 'set-cong-so', 'price' => 990000, 'sale' => null,
            'sizes' => ['S', 'M', 'L', 'XL'], 'colors' => ['Trắng', 'Đen'], 'featured' => false, 'new' => false,
            'description' => 'Set sơ mi lụa và quần tây ống đứng cùng màu tạo hiệu ứng kéo dài dáng người. Phong cách tối giản, sang trọng cho quý cô công sở.',
            'material' => 'Áo lụa satin (polyester pha spandex), quần vải tuyết mưa. Giặt tay hoặc giặt máy chế độ nhẹ; ủi ở nhiệt độ thấp.',
        ],
        // ---------------- Áo khoác ----------------
        [
            'name' => 'Áo blazer dáng suông vai đệm nhẹ', 'category' => 'blazer', 'price' => 890000, 'sale' => 690000,
            'sizes' => ['S', 'M', 'L'], 'colors' => ['Be', 'Đen', 'Hồng phấn'], 'featured' => true, 'new' => false,
            'description' => 'Blazer dáng suông, vai đệm nhẹ và hai túi nắp, món đồ khoác hợp mọi phong cách từ công sở đến dạo phố. Khoác ngoài áo thun basic cùng jeans là đủ sành điệu.',
            'material' => 'Vải tuyết mưa (polyester pha viscose), lót lụa toàn thân. Giặt khô; treo bằng móc vai rộng để giữ phom.',
        ],
        [
            'name' => 'Áo blazer tweed viền tua', 'category' => 'blazer', 'price' => 990000, 'sale' => null,
            'sizes' => ['S', 'M', 'L'], 'colors' => ['Kem', 'Hồng phấn'], 'featured' => false, 'new' => true,
            'description' => 'Blazer tweed dáng ngắn với viền tua rua và hàng cúc kim loại vàng, điểm nhấn sang trọng cho mùa thu. Khoác ngoài đầm suông hoặc phối cùng chân váy tweed thành set.',
            'material' => 'Tweed dệt (55% polyester, 35% acrylic, 10% len), lót lụa. Giặt khô; không giặt máy.',
        ],
        [
            'name' => 'Áo cardigan len mỏng cúc ngọc trai', 'category' => 'cardigan', 'price' => 429000, 'sale' => null,
            'sizes' => ['S', 'M', 'L'], 'colors' => ['Hồng phấn', 'Kem', 'Xanh baby'], 'featured' => true, 'new' => false,
            'description' => 'Cardigan len mỏng với hàng cúc ngọc trai nhỏ xinh, mặc như áo hoặc khoác nhẹ trong phòng máy lạnh. Gam màu pastel dịu dàng, cực kỳ dễ phối.',
            'material' => 'Len pha (60% viscose, 40% nylon), mềm và không xù. Giặt tay với nước lạnh; phơi phẳng.',
        ],
        [
            'name' => 'Áo cardigan croptop dệt kim', 'category' => 'cardigan', 'price' => 369000, 'sale' => 289000,
            'sizes' => ['S', 'M', 'L'], 'colors' => ['Tím lavender', 'Trắng'], 'featured' => false, 'new' => true,
            'description' => 'Cardigan croptop dệt kim họa tiết vặn thừng, dáng ngắn hợp cùng quần cạp cao hay chân váy midi. Gam tím lavender mới lạ cho tủ đồ mùa thu.',
            'material' => 'Sợi dệt kim (acrylic pha nylon). Giặt tay nhẹ; không vắt xoắn.',
        ],
        [
            'name' => 'Áo măng tô dáng dài thắt đai', 'category' => 'ao-mang-to', 'price' => 1290000, 'sale' => null,
            'sizes' => ['S', 'M', 'L'], 'colors' => ['Be', 'Nâu'], 'featured' => false, 'new' => true,
            'description' => 'Áo măng tô dài qua gối, ve áo bản lớn và đai thắt eo, món đầu tư xứng đáng cho mùa lạnh. Phom áo đứng, khoác ngoài cả đầm lẫn quần đều thanh lịch.',
            'material' => 'Dạ pha (50% len, 50% polyester), lót lụa. Giặt khô; bảo quản trong túi treo áo.',
        ],
        // ---------------- Phụ kiện ----------------
        [
            'name' => 'Túi kẹp nách da mềm', 'category' => 'tui-xach', 'price' => 459000, 'sale' => null,
            'sizes' => ['Free'], 'colors' => ['Kem', 'Đen', 'Hồng phấn'], 'featured' => true, 'new' => false,
            'description' => 'Túi kẹp nách dáng bầu, da mềm nhẹ với quai ngắn vừa vặn dưới cánh tay. Ngăn chính đủ rộng cho điện thoại, ví và son môi. Kích thước 26 x 14 x 8 cm.',
            'material' => 'Da PU cao cấp, lót vải dù. Lau bằng khăn mềm hơi ẩm; tránh để nơi nắng nóng hoặc ẩm thấp.',
        ],
        [
            'name' => 'Túi tote canvas thêu hoa', 'category' => 'tui-xach', 'price' => 259000, 'sale' => 199000,
            'sizes' => ['Free'], 'colors' => ['Kem'], 'featured' => false, 'new' => false,
            'description' => 'Túi tote canvas dày dặn thêu hoa nhỏ ở góc, đủ rộng cho laptop 14 inch và sách vở. Người bạn đồng hành lý tưởng cho ngày đi học, đi làm. Kích thước 38 x 35 x 10 cm.',
            'material' => 'Vải canvas 100% cotton, quai đeo may gia cố. Giặt tay với nước lạnh; phơi trong bóng râm.',
        ],
        [
            'name' => 'Kẹp tóc nơ lụa bản lớn', 'category' => 'kep-toc-khan', 'price' => 129000, 'sale' => null,
            'sizes' => ['Free'], 'colors' => ['Hồng phấn', 'Đen', 'Kem'], 'featured' => false, 'new' => false,
            'description' => 'Kẹp tóc nơ lụa bản lớn, điểm nhấn ngọt ngào cho kiểu tóc buộc thấp hay tóc xõa. Kẹp kim loại chắc chắn, giữ tóc cả ngày không tuột.',
            'material' => 'Lụa satin, kẹp hợp kim không gỉ. Tránh tiếp xúc nước hoa và hóa chất; cất trong hộp khi không dùng.',
        ],
        [
            'name' => 'Khuyên tai ngọc trai giọt nước', 'category' => 'trang-suc', 'price' => 199000, 'sale' => null,
            'sizes' => ['Free'], 'colors' => ['Vàng champagne', 'Bạc'], 'featured' => false, 'new' => true,
            'description' => 'Khuyên tai ngọc trai nhân tạo hình giọt nước, thanh mảnh và tinh tế, hợp với cả trang phục công sở lẫn đầm dự tiệc. Chuôi bạc chống dị ứng, an toàn cho tai nhạy cảm.',
            'material' => 'Ngọc trai nhân tạo, chuôi bạc 925 mạ vàng hoặc mạ bạch kim. Tháo ra khi tắm, bơi; lau bằng khăn mềm và cất trong hộp kín.',
        ],
        // ---------------- Đồ ngủ ----------------
        [
            'name' => 'Bộ pijama lụa dài tay viền ren', 'category' => 'pijama', 'price' => 590000, 'sale' => 459000,
            'sizes' => ['S', 'M', 'L'], 'colors' => ['Hồng phấn', 'Kem'], 'featured' => false, 'new' => false,
            'description' => 'Bộ pijama lụa dài tay với viền ren tinh tế ở cổ và gấu áo, mát mịn khi chạm vào da. Món quà ý nghĩa cho bản thân hay người thương.',
            'material' => 'Lụa satin (95% polyester, 5% spandex), ren cotton. Giặt tay với nước lạnh; phơi trong bóng râm.',
        ],
        [
            'name' => 'Bộ pijama cotton cộc tay họa tiết', 'category' => 'pijama', 'price' => 359000, 'sale' => null,
            'sizes' => ['S', 'M', 'L'], 'colors' => ['Xanh baby', 'Hồng phấn'], 'featured' => false, 'new' => false,
            'description' => 'Bộ pijama cotton cộc tay, quần lửng với họa tiết kẻ caro nhỏ xinh. Chất vải thấm hút mồ hôi tốt, dễ chịu cho giấc ngủ ngon.',
            'material' => '100% cotton thô mềm. Giặt máy ở 30°C; có thể sấy ở nhiệt độ thấp.',
        ],
        [
            'name' => 'Váy ngủ lụa hai dây', 'category' => 'vay-ngu', 'price' => 390000, 'sale' => null,
            'sizes' => ['S', 'M', 'L'], 'colors' => ['Đen', 'Hồng phấn', 'Tím lavender'], 'featured' => false, 'new' => false,
            'description' => 'Váy ngủ lụa hai dây dáng suông dài qua gối, phần ngực viền ren mảnh nữ tính. Mềm mại, nhẹ tênh cho những đêm hè oi ả.',
            'material' => 'Lụa satin (100% polyester), ren nylon. Giặt tay nhẹ với nước lạnh; không vắt.',
        ],
    ];

    public function run(): void
    {
        // Nạp sẵn danh mục cha (eager loading) để vòng lặp bên dưới không tốn thêm truy vấn
        $categories = Category::query()->with('parent')->get()->keyBy('slug');
        $productsWithLocalImages = 0;

        foreach (self::CATALOG as $index => $item) {
            $category = $categories[$item['category']];
            $rootCategorySlug = $category->parent?->slug ?? $category->slug;
            $slug = Str::slug($item['name']);

            // Hàng mới về: tạo trong 20 ngày gần đây. Hàng cũ: tạo 7–8 tháng trước, trước mọi đơn hàng mẫu.
            $createdAt = $item['new']
                ? now()->subDays(fake()->numberBetween(1, 20))
                : now()->subDays(fake()->numberBetween(200, 240));

            $imageCount = match (true) {
                $item['featured'] => 4,
                $rootCategorySlug === 'phu-kien' => 2,
                default => 3,
            };
            $images = SeedImage::product($slug, $rootCategorySlug, $imageCount);

            if (! str_starts_with($images[0], 'http')) {
                $productsWithLocalImages++;
            }

            // forceCreate = create() nhưng bỏ qua $fillable, để ghi được created_at theo ý muốn.
            // Chỉ dùng trong seeder vì dữ liệu do chính nhóm viết, không đến từ người dùng.
            $product = Product::forceCreate([
                'category_id' => $category->id,
                'name' => $item['name'],
                'slug' => $slug,
                'description' => $item['description'],
                'material' => $item['material'],
                'price' => $item['price'],
                'sale_price' => $item['sale'],
                'thumbnail' => $images[0],
                'is_featured' => $item['featured'],
                'is_active' => true,
                'created_at' => $createdAt,
                'updated_at' => $createdAt,
            ]);

            $product->images()->createMany(array_map(
                fn (string $path, int $position): array => ['path' => $path, 'sort_order' => $position],
                $images,
                array_keys($images),
            ));

            foreach ($item['sizes'] as $size) {
                foreach ($item['colors'] as $color) {
                    $product->variants()->create([
                        'size' => $size,
                        'color' => $color,
                        'color_hex' => self::COLORS[$color],
                        // VD: BL001-M-HONGPHAN (số thứ tự sản phẩm - size - màu không dấu)
                        'sku' => sprintf('BL%03d-%s-%s', $index + 1, Str::upper($size), Str::upper(Str::slug($color, ''))),
                        'stock' => $this->randomStock(),
                    ]);
                }
            }
        }

        $this->command?->info(sprintf(
            'Đã tạo %d sản phẩm: %d dùng ảnh trong public/images/seed, %d dùng ảnh picsum.',
            count(self::CATALOG),
            $productsWithLocalImages,
            count(self::CATALOG) - $productsWithLocalImages,
        ));
    }

    /**
     * Phần lớn biến thể còn nhiều hàng; khoảng 8% sắp hết (1–4) và 4% hết hàng,
     * đủ để demo dòng "Chỉ còn 3 sản phẩm", ô size bị khóa và thẻ cảnh báo trên dashboard.
     */
    private function randomStock(): int
    {
        $roll = fake()->numberBetween(1, 100);

        return match (true) {
            $roll <= 4 => 0,
            $roll <= 12 => fake()->numberBetween(1, 4),
            default => fake()->numberBetween(8, 40),
        };
    }
}
