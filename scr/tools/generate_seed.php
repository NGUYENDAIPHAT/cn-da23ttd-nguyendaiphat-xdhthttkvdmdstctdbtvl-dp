<?php
$root = dirname(__DIR__);
$names = [
['Kẹo dừa truyền thống',4],['Kẹo dừa sữa',4],['Kẹo dừa bơ',4],['Kẹo dừa cacao',4],['Kẹo dừa lá dứa',4],['Kẹo dừa mè đen',4],
['Dừa sáp Trà Vinh',4],['Dừa xiêm xanh',4],['Dừa khô lát',4],['Cơm dừa sấy',4],['Sữa dừa lon',4],['Mứt dừa non',4],
['Mãng cầu xiêm',2],['Mãng cầu Ta',2],['Bưởi Năm Roi',2],['Cam sành Tam Bình',2],['Sầu riêng Ri6',2],['Xoài Cát Chu',2],
['Chôm chôm Java',2],['Vú sữa Lò Rèn',2],['Quýt hồng Lai Vung',2],['Chuối sứ',2],['Ổi Nữ Hoàng',2],['Mít thái',2],
['Khoai lang tím',5],['Khoai lang mật',5],['Gạo ST25',5],['Gạo Nàng Nhen',5],['Gạo lứt đỏ',5],['Đậu phộng rang',5],
['Chuối sấy',3],['Mãng cầu sấy',3],['Xoài sấy dẻo',3],['Khoai lang sấy',3],['Mit sấy',3],['Sầu riêng sấy',3],
['Trà khổ qua rừng',6],['Trà sen Vĩnh Long',6],['Trà atiso',6],['Bột ca cao',6],['Nước mãng cầu',6],['Nước chanh dây',6],
['Chao Phước Hòa',7],['Tương Hủn',7],['Mắm cá lóc',7],['Nước mắm Bến Tre',7],['Ớt bột An Giang',7],['Muối tôm',7],
['Khô cá lóc',8],['Khô cá sặc',8],['Khô tôm Cà Mau',8],['Khô mực',8],['Cá khô sặc bổi',8],['Nem chua chay',8],
['Hủ tiếu khô Sáu Thạnh',9],['Bánh phồng khoai lang',9],['Bánh tráng mè',9],['Bánh pía',1],['Bánh in',1],['Bánh bò thốt nốt',1],
];

$sql = "\n-- 60 sản phẩm mẫu\n";
$imageDir = $root . '/assets/images/products';
if (!is_dir($imageDir)) mkdir($imageDir, 0777, true);

for ($i = 0; $i < count($names); $i++) {
    $name = $names[$i][0]; $cat = $names[$i][1];
    $slug = slug($name);
    $sku = 'VL-' . str_pad((string)($i + 1), 3, '0', STR_PAD_LEFT);
    $brand = ($i % 6) + 1;
    $price = [45000,65000,85000,120000,160000,220000,280000,350000][($i * 3) % 8];
    $sale = $i % 4 === 0 ? round($price * 0.85) : $price;
    $stock = 20 + (($i * 7) % 180);
    $sql .= "INSERT INTO products(category_id,brand_id,name,slug,sku,origin,price,sale_price,stock,short_description,description,status,is_featured,is_new,rating,sold_count) VALUES "
      . "($cat,$brand,'" . esc($name) . "','" . $slug . "','" . $sku . "','Vĩnh Long'," . $price . "," . ($sale === $price ? 'NULL' : $sale) . "," . $stock . ","
      . "'" . esc("$name được tuyển chọn từ nguồn nông sản và làng nghề Vĩnh Long.") . "','"
      . esc("$name là đặc trưng hương vị miền Tây, được đóng gói cẩn thận, bảo đảm chất lượng và tươi ngon.") . "','active'," . (($i < 12 || $i % 10 === 0) ? 1 : 0) . "," . ($i >= 54 ? 1 : 0) . "," . (42 + ($i % 9)) / 10 . "," . (30 + (($i * 11) % 300)) . ");\n";
    $productId = $i + 1;
    $sql .= "INSERT INTO product_details(product_id,ingredients,weight,packaging,expiry,usage_guide,storage_guide,manufacturer,certifications) VALUES "
      . "(" . $productId . ",'" . esc("Nguyên liệu tuyển chọn cho $name") . "','500g','Hộp/ túi kín','12 tháng','Dùng trực tiếp hoặc chế biến theo khẩu vị','Bảo quản nơi khô ráo, thoáng mát','Làng nghề Vĩnh Long','Hồ sơ OCOP đang cập nhật');\n";
    $image = $slug === 'dau-phong-rang'
        ? 'assets/images/products/au-phong-rang.jpg'
        : "assets/images/products/$slug.svg";
    $sql .= "INSERT INTO product_images(product_id,image_url,is_primary,sort_order) VALUES ($productId,'" . $image . "',1,1);\n";
    if ($slug !== 'dau-phong-rang') {
        createSvg($imageDir . '/' . $slug . '.svg', $name, $cat);
    }
}

$sql .= "\nINSERT INTO news(title,slug,summary,content,image,author,status) VALUES\n";
$news = [
['Khám phá đặc sản miền Tây Vĩnh Long','kham-pha-dac-san-mien-tay-vinh-long','Hành trình tìm ra những nông sản và làng nghề tiêu biểu của Vĩnh Long.','Vĩnh Long sở hữu chuỗi đặc sản phong phú từ trái cây, bánh kẹo đến hải sản và nông sản.','assets/images/news/vinh-long.svg','Biên tập viên'],
['Cách chọn bưởi Năm Roi ngon','cach-chon-buoi-nam-roi-ngon','Mẹo nhận biết múi bưởi mọng nước và tách bưởi sạch vỏ.','Chọn quả có gai đều, lớp vỏ mỏng, cầm nặng tay và không có vùng nứt gãy.','assets/images/news/buoi.svg','Biên tập viên'],
['Hương vị kẹo dừa truyền thống','huong-vi-keo-dua-truyen-thong','Làng nghề kẹo dừa và bí quyết giữ hương vị lâu đời.','Kẹo dừa được nấu kỹ từ cơm dừa, sữa và đường rồi cắt thành từng miếng thơm béo.','assets/images/news/keo-dua.svg','Biên tập viên'],
];
foreach ($news as $n) {
    $sql .= "('" . esc($n[0]) . "','" . esc($n[1]) . "','" . esc($n[2]) . "','" . esc($n[3]) . "','" . esc($n[4]) . "','" . esc($n[5]) . "','published'),\n";
}
$sql = rtrim($sql, ",\n") . ";\n";

$sql .= "\nINSERT INTO banners(title,subtitle,image,link,position,is_active) VALUES ('Khám phá hương vị Vĩnh Long','Đặc sản chất lượng từ nông trại và làng nghề','assets/images/banners/banner.svg','products.php','main',1);\n";
$sql .= "INSERT INTO coupons(code,discount_type,discount_value,min_order,is_active) VALUES ('VL50000','fixed',50000,500000,1);\n";
$sql .= "INSERT INTO settings(setting_key,setting_value) VALUES ('hotline','0397923776'),('store_name','Đặc Sản Vĩnh Long'),('shipping_fee','30000');\n";

file_put_contents($root . '/database/dac_san_vinh_long.sql', file_get_contents($root . '/database/dac_san_vinh_long.sql') . $sql);
echo "Generated 60 products and SVG images.\n";

function slug(string $text): string {
    $map=['đ'=>'d','á'=>'a','à'=>'a','ả'=>'a','ã'=>'a','ạ'=>'a','ă'=>'a','ắ'=>'a','ằ'=>'a','ẳ'=>'a','ẵ'=>'a','ặ'=>'a','â'=>'a','ấ'=>'a','ầ'=>'a','ẩ'=>'a','ẫ'=>'a','ậ'=>'a','é'=>'e','è'=>'e','ẻ'=>'e','ẽ'=>'e','ẹ'=>'e','ê'=>'e','ề'=>'e','ể'=>'e','ễ'=>'e','ệ'=>'e','í'=>'i','ì'=>'i','ỉ'=>'i','ĩ'=>'i','ị'=>'i','ó'=>'o','ò'=>'o','ỏ'=>'o','õ'=>'o','ọ'=>'o','ô'=>'o','ố'=>'o','ồ'=>'o','ổ'=>'o','ỗ'=>'o','ộ'=>'o','ơ'=>'o','ớ'=>'o','ờ'=>'o','ở'=>'o','ỡ'=>'o','ợ'=>'o','ú'=>'u','ù'=>'u','ủ'=>'u','ũ'=>'u','ụ'=>'u','ư'=>'u','ứ'=>'u','ừ'=>'u','ử'=>'u','ữ'=>'u','ự'=>'u','ý'=>'y','ỳ'=>'y','ỷ'=>'y','ỹ'=>'y','ỵ'=>'y'];
    $text = mb_strtolower(trim(strtr($text,$map)),'UTF-8');
    return trim(preg_replace('/[^a-z0-9]+/','-', $text),' -');
}
function esc(string $text): string {
    return str_replace(["\\","'"],["\\\\","''"],$text);
}
function createSvg(string $path, string $name, int $cat): void {
    $colors=[[247,196,70],[86,166,64],[173,216,120],[111,78,55],[155,207,92],[72,145,126]];
    $c=$colors[($cat-1)%count($colors)];
    $short=mb_substr($name,0,30,'UTF-8');
    $svg='<svg xmlns="http://www.w3.org/2000/svg" width="800" height="800" viewBox="0 0 800 800"><rect width="800" height="800" rx="36" fill="#f8f4e8"/><circle cx="400" cy="330" r="210" fill="rgb('.$c[0].','.$c[1].','.$c[2].')"/><circle cx="400" cy="330" r="165" fill="#fff"/><path d="M400 160c-70 70-70 190 0 270 70-80 70-200 0-270z" fill="#4e9b43"/><text x="400" y="680" text-anchor="middle" font-family="Arial" font-size="38" font-weight="700" fill="#2f3d25">'.htmlspecialchars($short).'</text><text x="400" y="730" text-anchor="middle" font-family="Arial" font-size="24" fill="#77735f">ĐẶC SẢN VĨNH LONG</text></svg>';
    file_put_contents($path,$svg);
}
