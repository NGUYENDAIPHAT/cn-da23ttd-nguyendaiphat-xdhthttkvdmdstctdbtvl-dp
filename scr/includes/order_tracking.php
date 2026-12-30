<?php
declare(strict_types=1);

function order_tracking_status_label(string $status): string
{
    return [
        'new'=>'Chờ xác nhận',
        'confirmed'=>'Đã xác nhận',
        'processing'=>'Đang đóng gói',
        'shipping'=>'Đang vận chuyển',
        'delivering'=>'Đang giao đến người nhận',
        'completed'=>'Đã giao hàng',
        'cancelled'=>'Đã hủy',
    ][$status] ?? 'Không xác định';
}

function order_tracking_progress_steps(string $status): array
{
    $steps = [
        ['key'=>'confirmed', 'label'=>'Đã xác nhận', 'icon'=>'fa-circle-check'],
        ['key'=>'processing', 'label'=>'Đang đóng gói', 'icon'=>'fa-box-open'],
        ['key'=>'shipping', 'label'=>'Đang vận chuyển', 'icon'=>'fa-truck-fast'],
        ['key'=>'delivering', 'label'=>'Đang giao hàng', 'icon'=>'fa-truck'],
        ['key'=>'completed', 'label'=>'Đã giao hàng', 'icon'=>'fa-house-circle-check'],
    ];
    $currentIndex = array_search($status, array_column($steps, 'key'), true);

    foreach ($steps as $index => &$step) {
        $step['state'] = $status === 'completed' || ($currentIndex !== false && $index < $currentIndex)
            ? 'complete'
            : ($currentIndex !== false && $index === $currentIndex ? 'current' : 'pending');
    }
    unset($step);

    return $steps;
}

function order_tracking_event_time(array $history, string $deliveryStatus): ?string
{
    foreach ($history as $event) {
        if (($event['delivery_status'] ?? null) === $deliveryStatus && !empty($event['created_at'])) {
            return (string)$event['created_at'];
        }
    }

    return null;
}

function order_tracking_progress(array $order, ?int $now = null): float
{
    $now = $now ?? time();
    $status = (string)($order['status'] ?? 'new');
    if ($status === 'completed') {
        return 100;
    }
    if ($status === 'cancelled') {
        return max(0, min(100, (float)($order['delivery_progress'] ?? 0)));
    }
    if ($status === 'delivering') {
        return 85;
    }
    if ($status !== 'shipping') {
        return 0;
    }

    $startedAt = !empty($order['delivery_shipping_started_at'])
        ? strtotime((string)$order['delivery_shipping_started_at'])
        : false;
    $estimatedAt = !empty($order['delivery_estimated_at'])
        ? strtotime((string)$order['delivery_estimated_at'])
        : false;
    if ($startedAt === false || $estimatedAt === false || $estimatedAt <= $startedAt) {
        return max(20, min(80, (float)($order['delivery_progress'] ?? 20)));
    }

    $fraction = max(0, min(1, ($now - $startedAt) / ($estimatedAt - $startedAt)));
    return max(20, min(80, 20 + ($fraction * 60)));
}

function order_tracking_timeline(array $order, array $history): array
{
    $stages = [
        'created'=>['label'=>'Đơn hàng đã được tạo', 'icon'=>'fa-clipboard-check'],
        'confirmed'=>['label'=>'Đã xác nhận', 'icon'=>'fa-circle-check'],
        'packing'=>['label'=>'Đang đóng gói', 'icon'=>'fa-box'],
        'shipping'=>['label'=>'Đang vận chuyển', 'icon'=>'fa-truck-fast'],
        'delivering'=>['label'=>'Đang giao đến người nhận', 'icon'=>'fa-truck'],
        'delivered'=>['label'=>'Đã nhận được hàng', 'icon'=>'fa-house-circle-check'],
    ];
    $rankByStatus = [
        'new'=>-1,
        'confirmed'=>1,
        'processing'=>2,
        'shipping'=>3,
        'delivering'=>4,
        'completed'=>5,
    ];
    $status = (string)($order['status'] ?? 'new');
    $cancelled = $status === 'cancelled';
    $currentRank = $rankByStatus[$status] ?? -1;
    $events = [];
    foreach ($history as $event) {
        $key = (string)$event['delivery_status'];
        if (isset($stages[$key]) && !isset($events[$key])) {
            $events[$key] = $event;
        }
    }
    if ($cancelled) {
        $currentRank = 0;
        foreach (array_keys($stages) as $index=>$key) {
            if (isset($events[$key])) {
                $currentRank = max($currentRank, $index);
            }
        }
    }

    $timeline = [];
    foreach (array_keys($stages) as $index=>$key) {
        $event = $events[$key] ?? null;
        $complete = $cancelled
            ? $index <= $currentRank
            : ($status === 'completed' || $index < $currentRank);
        $active = !$cancelled && $index === $currentRank;
        if ($key === 'created' && !$cancelled) {
            $complete = true;
            $active = false;
        }
        if ($key === 'delivered' && $status !== 'completed') {
            $complete = false;
            $active = false;
        }
        $timeline[] = [
            'key'=>$key,
            'label'=>$stages[$key]['label'],
            'icon'=>$stages[$key]['icon'],
            'state'=>$complete ? 'complete' : ($active ? 'current' : 'pending'),
            'time'=>$event['created_at'] ?? ($key === 'created' ? ($order['created_at'] ?? null) : null),
            'location'=>$event['location'] ?? null,
        ];
    }
    return $timeline;
}
