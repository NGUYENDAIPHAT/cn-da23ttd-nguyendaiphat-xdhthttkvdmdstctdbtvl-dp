<?php
declare(strict_types=1);

return [
    'free_shipping' => [
        'enabled' => true,
        'double_dates' => true,
        'birthdays' => true,
        'fixed_holidays' => [
            '01-01' => 'Tết Dương lịch',
            '02-14' => 'Ngày Valentine',
            '03-08' => 'Ngày Quốc tế Phụ nữ',
            '04-30' => 'Ngày Giải phóng miền Nam',
            '05-01' => 'Ngày Quốc tế Lao động',
            '06-01' => 'Ngày Quốc tế Thiếu nhi',
            '09-02' => 'Quốc khánh',
            '10-20' => 'Ngày Phụ nữ Việt Nam',
            '11-20' => 'Ngày Nhà giáo Việt Nam',
            '12-24' => 'Lễ Giáng sinh',
        ],
        'additional_dates' => [],
    ],
];
