<?php
$footerStoreConfig = require __DIR__ . '/../config/store.php';
$footerSocials = [
  ['key' => 'youtube', 'label' => 'YouTube', 'icon' => 'fa-brands fa-youtube'],
  ['key' => 'tiktok', 'label' => 'TikTok', 'icon' => 'fa-brands fa-tiktok'],
  ['key' => 'instagram', 'label' => 'Instagram', 'icon' => 'fa-brands fa-instagram'],
];
?>
<footer class="footer">
  <div class="container">
    <div class="row g-4">
      <div class="col-12 col-lg-7">
        <div class="brand footer-brand"><span class="brand-mark"><i class="fa-solid fa-leaf"></i></span><span><strong>ĐẶC SẢN</strong><small>VĨNH LONG</small></span></div>
        <p>Giữ gìn hương vị miền Tây qua từng nông sản, đặc sản được tuyển chọn kỹ càng.</p>
      </div>
      <div class="col-12 col-lg-5">
        <h6>Liên hệ</h6>
        <p><i class="fa-solid fa-phone" aria-hidden="true"></i> <a href="tel:0397923776">0397923776</a></p>
        <p><i class="fa-solid fa-envelope" aria-hidden="true"></i> <a href="mailto:dfat0612@gmail.com">dfat0612@gmail.com</a></p>
        <?php
        $availableSocials = [];
        foreach ($footerSocials as $social) {
          $url = trim((string)($footerStoreConfig['social_links'][$social['key']] ?? ''));
          $scheme = strtolower((string)parse_url($url, PHP_URL_SCHEME));
          if (filter_var($url, FILTER_VALIDATE_URL) && in_array($scheme, ['http', 'https'], true)) {
            $availableSocials[] = $social + ['url' => $url];
          }
        }
        ?>
        <?php if ($availableSocials): ?>
          <div class="footer-socials" aria-label="Mạng xã hội">
            <?php foreach ($availableSocials as $social): ?>
              <a href="<?= e($social['url']) ?>" target="_blank" rel="noopener noreferrer" aria-label="<?= e($social['label']) ?>" title="<?= e($social['label']) ?>">
                <i class="<?= e($social['icon']) ?>" aria-hidden="true"></i>
              </a>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </div>
  <div class="copyright">NguyendaiPhat@DacSanVinhLong2026</div>
</footer>
<div id="toast" class="toast-box"></div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e($base_url ?? '.') ?>/assets/js/app.js?v=17"></script>
</body>
</html>
