<?php
$bankName = trim((string)($vietqrConfig['bank_name'] ?? ''));
$bankId = trim((string)($vietqrConfig['bank_id'] ?? ''));
$accountNo = trim((string)($vietqrConfig['account_no'] ?? ''));
$accountName = trim((string)($vietqrConfig['account_name'] ?? ''));
?>
<section class="vietqr-box" aria-labelledby="vietqr-heading">
  <div class="vietqr-heading">
    <span class="vietqr-icon"><i class="fa-solid fa-building-columns" aria-hidden="true"></i></span>
    <div><h5 id="vietqr-heading">Chuyển khoản ngân hàng</h5><p>Quét mã bằng ứng dụng ngân hàng để thanh toán</p></div>
  </div>
  <?php if (!$vietqrConfigured): ?>
    <div class="alert alert-warning mb-0" role="status">
      Tài khoản VietQR chưa được cấu hình. Vui lòng điền thông tin ngân hàng trong <code>config/vietqr.php</code>.
    </div>
  <?php else: ?>
    <div class="vietqr-content">
      <div class="vietqr-image-wrap">
        <img
          class="vietqr-image"
          <?php if (!empty($showQrImmediately) && $transferQrUrl): ?>src="<?= e($transferQrUrl) ?>"<?php endif; ?>
          data-qr-src="<?= e((string)$transferQrUrl) ?>"
          alt="Mã QR thanh toán VietQR"
          width="280"
          height="280"
        >
        <p class="vietqr-image-error" hidden>Không tải được mã QR. Bạn có thể chuyển khoản theo thông tin bên cạnh.</p>
      </div>
      <div class="vietqr-details">
        <dl>
          <div><dt>Ngân hàng</dt><dd><?= e($bankName !== '' ? $bankName : $bankId) ?></dd></div>
          <div>
            <dt>Số tài khoản</dt>
            <dd class="vietqr-copy-row">
              <span><?= e($accountNo) ?></span>
              <button type="button" class="btn btn-sm btn-outline-success" data-copy-value="<?= e($accountNo) ?>" data-copy-label="Sao chép">Sao chép</button>
            </dd>
          </div>
          <div><dt>Chủ tài khoản</dt><dd><?= e($accountName) ?></dd></div>
          <div><dt>Số tiền</dt><dd class="vietqr-amount"><?= money($transferAmount) ?></dd></div>
          <div>
            <dt>Nội dung chuyển khoản</dt>
            <dd class="vietqr-copy-row">
              <span><?= e($transferContent) ?></span>
              <button type="button" class="btn btn-sm btn-outline-success" data-copy-value="<?= e($transferContent) ?>" data-copy-label="Sao chép">Sao chép</button>
            </dd>
          </div>
        </dl>
        <ol class="vietqr-instructions">
          <li>Mở ứng dụng ngân hàng và chọn quét mã QR.</li>
          <li>Kiểm tra đúng số tiền và nội dung trước khi xác nhận.</li>
          <li>Đơn hàng vẫn chờ xác nhận giao dịch; website không tự xác nhận thanh toán.</li>
        </ol>
      </div>
    </div>
  <?php endif; ?>
</section>
<script>
document.addEventListener('click', async (event) => {
  const button = event.target.closest('[data-copy-value]');
  if (!button) return;
  const value = button.dataset.copyValue || '';
  try {
    if (navigator.clipboard && window.isSecureContext) {
      await navigator.clipboard.writeText(value);
    } else {
      const field = document.createElement('textarea');
      field.value = value;
      field.style.position = 'fixed';
      field.style.opacity = '0';
      document.body.appendChild(field);
      field.select();
      const copied = document.execCommand('copy');
      field.remove();
      if (!copied) throw new Error('copy failed');
    }
    button.textContent = 'Đã sao chép';
    window.setTimeout(() => { button.textContent = button.dataset.copyLabel || 'Sao chép'; }, 1600);
  } catch (error) {
    window.alert('Không thể sao chép tự động. Vui lòng chọn và sao chép nội dung thủ công.');
  }
});
</script>
