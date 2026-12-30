<?php
declare(strict_types=1);

require_once __DIR__ . '/functions.php';

function configured_shipping_fee(): float
{
    $statement = db()->prepare('SELECT setting_value FROM settings WHERE setting_key=? LIMIT 1');
    $statement->execute(['shipping_fee']);
    $value = $statement->fetchColumn();

    return $value !== false ? max(0, (float)$value) : 30000.0;
}

function active_free_shipping_promotion(?int $userId = null, ?DateTimeImmutable $now = null): ?array
{
    static $config = null;
    if ($config === null) {
        $config = require __DIR__ . '/../config/promotions.php';
    }

    $promotion = $config['free_shipping'] ?? [];
    if (empty($promotion['enabled'])) {
        return null;
    }

    $now ??= new DateTimeImmutable('now');
    $today = $now->format('Y-m-d');
    $monthDay = $now->format('m-d');

    if (!empty($promotion['fixed_holidays'][$monthDay])) {
        return ['name' => $promotion['fixed_holidays'][$monthDay], 'type' => 'holiday'];
    }

    if (!empty($promotion['additional_dates'][$today])) {
        return ['name' => $promotion['additional_dates'][$today], 'type' => 'holiday'];
    }

    if (!empty($promotion['double_dates']) && $now->format('d') === $now->format('m')) {
        return ['name' => 'Ngày hội số đôi ' . $now->format('d/m'), 'type' => 'double_date'];
    }

    if (!empty($promotion['birthdays']) && ($userId ?? 0) > 0) {
        $statement = db()->prepare('SELECT date_of_birth FROM users WHERE id=? AND is_active=1 LIMIT 1');
        $statement->execute([$userId]);
        $dateOfBirth = $statement->fetchColumn();

        if (is_string($dateOfBirth) && substr($dateOfBirth, 5, 5) === $monthDay) {
            return ['name' => 'Sinh nhật của bạn', 'type' => 'birthday'];
        }
    }

    return null;
}

function is_valid_date_of_birth(string $value): bool
{
    $value = trim($value);
    if ($value === '') {
        return true;
    }

    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
    $errors = DateTimeImmutable::getLastErrors();

    return $date !== false
        && $date->format('Y-m-d') === $value
        && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))
        && $date <= new DateTimeImmutable('today');
}

function calculate_coupon_discount(string $code, float $subtotal, bool $lockForUpdate = false): array
{
    $code = strtoupper(trim($code));
    if ($code === '' || strlen($code) > 50) {
        return ['coupon' => null, 'discount' => 0.0, 'error' => 'Vui lòng nhập mã voucher hợp lệ.'];
    }

    $sql = 'SELECT id,code,discount_type,discount_value,min_order,starts_at,ends_at
            FROM coupons
            WHERE code=? AND is_active=1
              AND (starts_at IS NULL OR starts_at<=CURRENT_TIMESTAMP)
              AND (ends_at IS NULL OR ends_at>=CURRENT_TIMESTAMP)
            LIMIT 1';
    if ($lockForUpdate) {
        $sql .= ' FOR UPDATE';
    }

    $statement = db()->prepare($sql);
    $statement->execute([$code]);
    $coupon = $statement->fetch();
    if (!$coupon) {
        return ['coupon' => null, 'discount' => 0.0, 'error' => 'Mã voucher không tồn tại, đã hết hạn hoặc đang tạm ngưng.'];
    }

    if ($subtotal < (float)$coupon['min_order']) {
        return [
            'coupon' => $coupon,
            'discount' => 0.0,
            'error' => 'Đơn hàng chưa đạt giá trị tối thiểu để sử dụng voucher này.',
        ];
    }

    $value = (float)$coupon['discount_value'];
    if ($coupon['discount_type'] === 'percent') {
        $discount = $subtotal * min(100, max(0, $value)) / 100;
    } elseif ($coupon['discount_type'] === 'fixed') {
        $discount = $value;
    } else {
        return ['coupon' => null, 'discount' => 0.0, 'error' => 'Loại voucher không được hỗ trợ.'];
    }

    return [
        'coupon' => $coupon,
        'discount' => min(round($subtotal), max(0, round($discount))),
        'error' => '',
    ];
}
