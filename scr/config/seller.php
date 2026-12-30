<?php
declare(strict_types=1);

$districtGroups = [
    'Vĩnh Long cũ' => [
        'Thành phố Vĩnh Long' => 'Thành phố Vĩnh Long',
        'Thị xã Bình Minh' => 'Thị xã Bình Minh',
        'Bình Tân' => 'Bình Tân',
        'Long Hồ' => 'Long Hồ',
        'Mang Thít' => 'Mang Thít',
        'Tam Bình' => 'Tam Bình',
        'Trà Ôn' => 'Trà Ôn',
        'Vũng Liêm' => 'Vũng Liêm',
    ],
    'Bến Tre cũ' => [
        'Thành phố Bến Tre' => 'Thành phố Bến Tre',
        'Ba Tri' => 'Ba Tri',
        'Bình Đại' => 'Bình Đại',
        'Châu Thành' => 'Châu Thành (Bến Tre cũ)',
        'Chợ Lách' => 'Chợ Lách',
        'Giồng Trôm' => 'Giồng Trôm',
        'Mỏ Cày Bắc' => 'Mỏ Cày Bắc',
        'Mỏ Cày Nam' => 'Mỏ Cày Nam',
        'Thạnh Phú' => 'Thạnh Phú',
    ],
    'Trà Vinh cũ' => [
        'Thành phố Trà Vinh' => 'Thành phố Trà Vinh',
        'Thị xã Duyên Hải' => 'Thị xã Duyên Hải',
        'Càng Long' => 'Càng Long',
        'Cầu Kè' => 'Cầu Kè',
        'Cầu Ngang' => 'Cầu Ngang',
        'Châu Thành' => 'Châu Thành (Trà Vinh cũ)',
        'Duyên Hải' => 'Duyên Hải',
        'Tiểu Cần' => 'Tiểu Cần',
        'Trà Cú' => 'Trà Cú',
    ],
];
$districts = [];
foreach ($districtGroups as $group) {
    array_push($districts, ...array_values($group));
}

return [
    'upload_directory' => dirname(__DIR__)
        . DIRECTORY_SEPARATOR . 'public'
        . DIRECTORY_SEPARATOR . 'uploads',
    'upload_relative_directory' => 'public/uploads',
    'max_upload_bytes' => 5 * 1024 * 1024,
    'logo_mime_types' => [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
    ],
    'product_image_mime_types' => [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ],
    'license_mime_types' => [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'application/pdf' => 'pdf',
    ],
    'districts' => $districts,
    'district_groups' => $districtGroups,
];
