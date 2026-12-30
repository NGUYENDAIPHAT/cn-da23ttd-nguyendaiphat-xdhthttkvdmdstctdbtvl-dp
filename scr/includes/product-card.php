<?php $isCompactCard = !empty($compactCard); ?>
<article class="product-card<?= $isCompactCard ? ' product-card-compact' : '' ?>">
  <div class="image-wrap">
    <a href="product-detail.php?id=<?= (int)$p['id'] ?>">
      <?php $cardImage = product_image_url((int)$p['id']); ?>
      <?php if ($cardImage): ?>
        <img src="<?= e($cardImage) ?>" alt="<?= e($p['name']) ?>" loading="lazy">
      <?php else: ?>
        <div class="no-product-image" role="img" aria-label="Chưa có hình ảnh cho <?= e($p['name']) ?>">
          <i class="fa-solid fa-image"></i><span>Chưa có ảnh</span>
        </div>
      <?php endif; ?>
    </a>
    <?php if (!empty($p['sale_price']) && $p['sale_price'] < $p['price']): ?>
      <span class="discount">-<?= round((1 - $p['sale_price'] / $p['price']) * 100) ?>%</span>
    <?php endif; ?>
  </div>

  <div class="product-info">
    <?php if (!$isCompactCard): ?>
      <div class="rating">
        <i class="fa-solid fa-star"></i> <?= number_format((float)$p['rating'], 1) ?>
        <span class="text-muted">(<?= (int)$p['sold_count'] ?> đã bán)</span>
      </div>
    <?php endif; ?>

    <a class="product-name d-block" href="product-detail.php?id=<?= (int)$p['id'] ?>">
      <?= e($p['name']) ?>
    </a>

    <div class="product-card-bottom">
      <div class="product-price">
        <?= money((float)($p['sale_price'] ?: $p['price'])) ?>
        <?php $unit = product_unit_label($p); ?>
        <?php if ($unit): ?>/<?= e($unit) ?><?php endif; ?>
        <?php if (!empty($p['sale_price']) && $p['sale_price'] < $p['price']): ?>
          <del><?= money((float)$p['price']) ?></del>
        <?php endif; ?>
      </div>
      <?php if ($isCompactCard): ?>
        <button class="product-cart-button" type="button" data-add-cart="<?= (int)$p['id'] ?>"
                aria-label="Thêm <?= e($p['name']) ?> vào giỏ hàng">
          <i class="fa-solid fa-cart-shopping" aria-hidden="true"></i>
        </button>
      <?php endif; ?>
    </div>

    <?php if (!$isCompactCard): ?>
      <div class="card-actions">
        <a href="product-detail.php?id=<?= (int)$p['id'] ?>">Chi tiết</a>
        <button class="product-cart-button" type="button" data-add-cart="<?= (int)$p['id'] ?>"
                aria-label="Thêm <?= e($p['name']) ?> vào giỏ hàng">
          <i class="fa-solid fa-cart-shopping" aria-hidden="true"></i>
        </button>
      </div>
    <?php endif; ?>
  </div>
</article>
