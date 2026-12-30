<?php
declare(strict_types=1);

require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/order_tracking.php';
$mapConfig = require __DIR__ . '/config/maps.php';

if (!is_logged_in()) {
    header('Location: login.php?redirect=account.php');
    exit;
}

$code = trim((string)($_GET['code'] ?? ''));
$order = null;
if ($code !== '') {
    $stmt = db()->prepare('SELECT * FROM orders WHERE order_code=? AND user_id=? LIMIT 1');
    $stmt->execute([$code, logged_in_user_id()]);
    $order = $stmt->fetch();
}

$history = [];
if ($order) {
    $historyStmt = db()->prepare(
        'SELECT delivery_status,note,location,created_at
         FROM order_status_history WHERE order_id=? ORDER BY created_at DESC,id DESC'
    );
    $historyStmt->execute([(int)$order['id']]);
    $history = $historyStmt->fetchAll();
    $timeline = order_tracking_timeline($order, $history);
    $progress = order_tracking_progress($order);
    $progressSteps = order_tracking_progress_steps((string)$order['status']);
    $invoiceQuery = db()->prepare('SELECT invoice_code FROM invoices WHERE order_id=? LIMIT 1');
    $invoiceQuery->execute([(int)$order['id']]);
    $invoiceCode = $invoiceQuery->fetchColumn();
    $milestoneTimes = [
        'ordered'=>date('d/m/Y H:i', strtotime((string)$order['created_at'])),
        'confirmed'=>order_tracking_event_time($history, 'confirmed'),
        'packing'=>order_tracking_event_time($history, 'packing'),
        'shipping'=>$order['delivery_shipping_started_at'] ?: order_tracking_event_time($history, 'shipping'),
        'estimated'=>$order['delivery_estimated_at'] ?: null,
        'delivered'=>$order['delivered_at'] ?: order_tracking_event_time($history, 'delivered'),
    ];
}

$base_url = '.';
$page_title = 'Thông tin vận chuyển';
require __DIR__ . '/includes/header.php';
?>
<main class="shipping-timeline-page">
  <div class="container shipping-timeline-shell" data-track-order data-order-code="<?= e($code) ?>"
       data-csrf="<?= e(csrf_token()) ?>"
       data-shop-name="<?= e($mapConfig['shop_name']) ?>"
       data-shop-lat="<?= e((string)$mapConfig['shop_lat']) ?>"
       data-shop-lng="<?= e((string)$mapConfig['shop_lng']) ?>">
    <?php if (!$order): ?>
      <div class="customer-order-card">
        <div class="alert alert-warning mb-0">Không tìm thấy đơn hàng hoặc đơn không thuộc tài khoản hiện tại.</div>
      </div>
    <?php else: ?>
      <header class="shipping-timeline-header">
        <a href="order-detail.php?code=<?= rawurlencode($order['order_code']) ?>" aria-label="Quay lại"><i class="fa-solid fa-angle-left"></i></a>
        <h1>Thông tin vận chuyển</h1>
        <span class="shipping-help"><i class="fa-solid fa-circle-question"></i></span>
      </header>

      <section class="shipping-order-summary" aria-label="Thông tin đơn hàng và người nhận">
        <div class="shipping-order-summary-code">
          <span>Mã đơn hàng</span>
          <strong><?= e($order['order_code']) ?></strong>
          <a class="btn btn-success btn-sm shipping-invoice-link" data-invoice-link
             href="<?= e('invoice.php?invoice=' . rawurlencode((string)$invoiceCode)) ?>"
             <?= is_string($invoiceCode) ? '' : 'hidden' ?>>
            <i class="fa-solid fa-file-invoice"></i> Xem hóa đơn
          </a>
        </div>
        <div class="shipping-order-summary-recipient">
          <i class="fa-solid fa-location-dot" aria-hidden="true"></i>
          <div>
            <strong><?= e($order['customer_name']) ?> · <?= e($order['phone']) ?></strong>
            <span><?= e($order['address']) ?><?= $order['ward']?', '.e($order['ward']):'' ?><?= $order['province']?', '.e($order['province']):'' ?></span>
          </div>
        </div>
      </section>

      <section class="shipping-progress-card" aria-labelledby="shippingProgressTitle">
        <div class="shipping-journey-heading">
          <h2 id="shippingProgressTitle">Trạng thái giao hàng</h2>
          <span data-delivery-status><?= e(order_tracking_status_label((string)$order['status'])) ?></span>
        </div>
        <p class="shipping-journey-message" data-delivery-message aria-live="polite"></p>
        <div class="shipping-progress-steps" data-progress-steps aria-label="Các bước giao hàng">
          <?php foreach ($progressSteps as $step): ?>
            <div class="shipping-progress-step is-<?= e($step['state']) ?>" data-progress-step data-step-key="<?= e($step['key']) ?>"<?= $step['state']==='current'?' aria-current="step"':'' ?>>
              <span class="shipping-progress-step-icon"><i class="fa-solid <?= $step['state']==='complete'?'fa-check':e($step['icon']) ?>"></i></span>
              <strong><?= e($step['label']) ?></strong>
            </div>
          <?php endforeach; ?>
        </div>
      </section>

      <section class="shipping-milestones-card" aria-label="Thời gian xử lý và giao hàng">
        <h2>Thời gian vận chuyển</h2>
        <div class="shipping-milestones-grid">
          <div><span>Ngày đặt hàng</span><strong data-milestone="ordered"><?= e($milestoneTimes['ordered']) ?></strong></div>
          <div><span>Thời gian xác nhận</span><strong data-milestone="confirmed"><?= $milestoneTimes['confirmed'] ? e(date('d/m/Y H:i', strtotime($milestoneTimes['confirmed']))) : 'Chưa xác nhận đơn hàng' ?></strong></div>
          <div><span>Bắt đầu vận chuyển</span><strong data-milestone="shipping"><?= $milestoneTimes['shipping'] ? e(date('d/m/Y H:i', strtotime($milestoneTimes['shipping']))) : 'Chưa bàn giao cho đơn vị vận chuyển' ?></strong></div>
          <div><span>Dự kiến nhận hàng</span><strong data-milestone="estimated"><?= $milestoneTimes['estimated'] ? e(date('d/m/Y H:i', strtotime($milestoneTimes['estimated']))) : 'Sẽ được xác định khi bắt đầu vận chuyển' ?></strong></div>
          <div><span>Giao hàng thành công</span><strong data-milestone="delivered"><?= $milestoneTimes['delivered'] ? e(date('d/m/Y H:i', strtotime($milestoneTimes['delivered']))) : 'Chưa giao hàng thành công' ?></strong></div>
        </div>
      </section>

      <section class="shipping-timeline-provider" aria-label="Đơn vị vận chuyển">
        <div class="shipping-truck-box"><i class="fa-solid fa-truck-fast"></i></div>
        <div class="shipping-provider-main">
          <strong><?= e($order['courier_name'] ?: 'Đơn vị vận chuyển') ?></strong>
          <?php if (!empty($order['tracking_code'])): ?>
            <div class="shipping-tracking-code-row">
              <span>Mã vận đơn:</span>
              <b data-tracking-code><?= e($order['tracking_code']) ?></b>
              <button type="button" class="shipping-copy-button" data-copy-tracking>
                <i class="fa-regular fa-copy" aria-hidden="true"></i> Sao chép
              </button>
              <span class="shipping-copy-feedback" data-copy-feedback role="status" aria-live="polite"></span>
            </div>
          <?php else: ?>
            <span class="shipping-tracking-missing">Chưa có mã vận đơn</span>
          <?php endif; ?>
        </div>
        <div class="shipping-provider-order">
          <a class="shipping-detail-link" href="order-detail.php?code=<?= rawurlencode($order['order_code']) ?>">
            <i class="fa-regular fa-file-lines" aria-hidden="true"></i> Thông tin đơn hàng
          </a>
        </div>
      </section>

      <section class="shipping-timeline-body">
        <div class="shipping-journey-grid">
          <section class="shipping-journey-card shipping-journey-info" aria-labelledby="shippingHistoryTitle">
            <div class="shipping-panel-heading">
              <h2 id="shippingHistoryTitle">Lịch sử vận chuyển</h2>
            </div>
            <div class="shipping-timeline-list" data-timeline-list>
              <?php foreach ($timeline as $item): ?>
                <article class="tracking-step is-<?= e($item['state']) ?>">
                  <?php $eventTimestamp = !empty($item['time']) ? strtotime((string)$item['time']) : false; ?>
                  <?php if ($eventTimestamp !== false): ?>
                    <time class="timeline-time" datetime="<?= e(date('Y-m-d\TH:i:s', $eventTimestamp)) ?>">
                      <span><?= date('d/m/Y', $eventTimestamp) ?></span>
                      <span><?= date('H:i', $eventTimestamp) ?></span>
                    </time>
                  <?php else: ?>
                    <span class="timeline-time timeline-time-empty">Chưa ghi nhận</span>
                  <?php endif; ?>
                  <span class="timeline-marker-column">
                    <span class="timeline-dot"><i class="fa-solid <?= $item['state']==='complete'?'fa-check':($item['state']==='current'?$item['icon']:'fa-circle') ?>"></i></span>
                  </span>
                  <div class="timeline-event">
                    <strong><?= e($item['label']) ?></strong>
                    <?php if ($item['state']==='complete'): ?><span class="timeline-step-state">Đã hoàn thành</span>
                    <?php elseif ($item['state']==='current'): ?><span class="timeline-step-state">Đang thực hiện</span><?php endif; ?>
                    <?php if (!empty($item['location'])): ?><span><?= e($item['location']) ?></span><?php endif; ?>
                  </div>
                </article>
              <?php endforeach; ?>
              <?php if ($order['status']==='cancelled'): ?>
                <div class="tracking-cancelled-note" data-cancelled-note><i class="fa-solid fa-circle-xmark"></i> Đơn hàng đã bị hủy. Không còn mô phỏng hành trình giao hàng.</div>
              <?php else: ?>
                <div class="tracking-cancelled-note" data-cancelled-note hidden><i class="fa-solid fa-circle-xmark"></i> Đơn hàng đã bị hủy. Không còn mô phỏng hành trình giao hàng.</div>
              <?php endif; ?>
            </div>
          </section>
          <aside class="shipping-journey-card shipping-journey-map-panel" aria-label="Bản đồ và tiến độ giao hàng">
            <div class="tracking-current-status status-<?= e((string)$order['status']) ?>">
              <strong><i class="fa-solid <?= $order['status']==='cancelled'?'fa-circle-xmark':(in_array($order['status'],['confirmed','completed'],true)?'fa-circle-check':'fa-truck-fast') ?>"></i> <?= e(order_tracking_status_label((string)$order['status'])) ?></strong>
              <?php if ($order['status']==='cancelled'): ?>
                <p>Đơn hàng đã bị hủy. Hành trình mô phỏng đã dừng.</p>
              <?php elseif ($order['status']==='new'): ?>
                <p>Đơn hàng đã được tạo và đang chờ cửa hàng xác nhận.</p>
              <?php endif; ?>
            </div>
            <div class="shipping-journey-details">
              <span><i class="fa-solid fa-location-dot"></i> <b data-delivery-location>Đang xác định hành trình</b></span>
              <span class="shipping-simulated-coordinates" data-simulated-coordinates hidden></span>
              <span><i class="fa-regular fa-clock"></i> <b data-delivery-eta>Đang tính thời gian dự kiến</b></span>
              <span><i class="fa-solid fa-box"></i> <b data-progress-caption>Tiến độ giao hàng</b>: <b data-delivery-progress><?= number_format($progress, 0) ?>%</b></span>
            </div>
            <div class="shipping-progress" role="progressbar" aria-label="Tiến độ giao hàng" aria-valuemin="0" aria-valuemax="100" aria-valuenow="<?= (int)round($progress) ?>">
              <span data-progress-bar style="width:<?= (int)round($progress) ?>%"></span>
            </div>
            <div class="delivery-map-wrapper">
              <div id="deliveryMap" class="delivery-map"
                   data-destination-lat="<?= e((string)($order['destination_lat'] ?? '')) ?>"
                   data-destination-lng="<?= e((string)($order['destination_lng'] ?? '')) ?>"
                   data-order-status="<?= e((string)$order['status']) ?>"
                   data-shipping-started="<?= e((string)($order['delivery_shipping_started_at'] ?? '')) ?>"
                   data-eta="<?= e((string)($order['delivery_estimated_at'] ?? '')) ?>"></div>
            </div>
            <div class="delivery-map-controls">
              <button type="button" class="btn btn-outline-success btn-sm" data-fit-route><i class="fa-solid fa-expand"></i> Xem toàn bộ tuyến đường</button>
              <button type="button" class="btn btn-outline-success btn-sm" data-view-vehicle><i class="fa-solid fa-truck-fast"></i> Xem vị trí xe</button>
            </div>
            <p class="shipping-simulation-disclaimer">Vị trí xe được mô phỏng theo tiến độ vận chuyển, không phải GPS thực tế.</p>
          </aside>
        </div>
      </section>
    <?php endif; ?>
  </div>
</main>
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css">
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
<script src="assets/js/shipping-timeline.js?v=<?= (int)filemtime(__DIR__ . '/assets/js/shipping-timeline.js') ?>"></script>
<?php require __DIR__ . '/includes/footer.php'; ?>
