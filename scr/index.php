<?php
$base_url='.';
$page_title='Đặc Sản Vĩnh Long - Nông sản miền Tây';
require_once __DIR__.'/includes/promotions.php';
$homeShippingPromotion=active_free_shipping_promotion(logged_in_user_id());
require __DIR__.'/includes/header.php';
$categories=db()->query('SELECT * FROM categories WHERE parent_id IS NULL AND is_active=1 ORDER BY sort_order')->fetchAll();
$news=db()->query('SELECT * FROM news WHERE status=\'published\' ORDER BY created_at DESC LIMIT 3')->fetchAll();

$homeFeatured=db()->query("SELECT p.*,c.name category_name,(SELECT pi.image_url FROM product_images pi WHERE pi.product_id=p.id AND pi.is_primary=1 ORDER BY pi.sort_order LIMIT 1) image_url FROM products p JOIN categories c ON c.id=p.category_id WHERE p.status='active' AND ".seller_public_product_condition('p')." ORDER BY p.sold_count DESC,p.is_featured DESC,p.id DESC LIMIT 4")->fetchAll();

$homeSections=[
  ['title'=>'Sản phẩm bán chạy','category'=>null,'limit'=>4,'featured'=>true],
  ['title'=>'Bánh kẹo & món ngon','category'=>1,'limit'=>4],
  ['title'=>'Chăm sóc cá nhân','category'=>14,'limit'=>4],
  ['title'=>'Combo tiết kiệm','category'=>13,'limit'=>4],
  ['title'=>'Đặc sản vùng miền Việt Nam','category'=>12,'limit'=>4],
  ['title'=>'Gạo & thực phẩm','category'=>5,'limit'=>4],
  ['title'=>'Gia vị & nước chấm','category'=>7,'limit'=>4],
  ['title'=>'Khác','category'=>15,'limit'=>4],
  ['title'=>'Quà tặng đặc sản','category'=>11,'limit'=>4],
  ['title'=>'Trà & thức uống','category'=>6,'limit'=>4],
  ['title'=>'Trái cây & nông sản','category'=>'2,3,4,5','limit'=>4],
];

foreach($homeSections as &$homeSection){
  if(!empty($homeSection['featured'])){
    $homeSection['products']=$homeFeatured;
  }elseif(is_string($homeSection['category'])&&str_contains($homeSection['category'],',')){
    $ids=array_map('intval',explode(',',$homeSection['category']));
    $placeholders=implode(',',array_fill(0,count($ids),'?'));
    $stmt=db()->prepare("SELECT p.*,c.name category_name,(SELECT pi.image_url FROM product_images pi WHERE pi.product_id=p.id AND pi.is_primary=1 ORDER BY pi.sort_order LIMIT 1) image_url FROM products p JOIN categories c ON c.id=p.category_id WHERE p.status='active' AND ".seller_public_product_condition('p')." AND p.category_id IN ($placeholders) ORDER BY p.is_featured DESC,p.sold_count DESC,p.id DESC LIMIT ?");
    $params=$ids;$params[]=(int)$homeSection['limit'];
    $stmt->execute($params);
    $homeSection['products']=$stmt->fetchAll();
  }else{
    $categoryId=(int)$homeSection['category'];
    $stmt=db()->prepare("SELECT p.*,c.name category_name,(SELECT pi.image_url FROM product_images pi WHERE pi.product_id=p.id AND pi.is_primary=1 ORDER BY pi.sort_order LIMIT 1) image_url FROM products p JOIN categories c ON c.id=p.category_id WHERE p.status='active' AND ".seller_public_product_condition('p')." AND p.category_id=? ORDER BY p.is_featured DESC,p.sold_count DESC,p.id DESC LIMIT ?");
    $stmt->execute([$categoryId,(int)$homeSection['limit']]);
    $homeSection['products']=$stmt->fetchAll();
  }
}
unset($homeSection);
?>
<main>
  <section class="hero-slider" data-hero-slider aria-label="Banner đặc sản Vĩnh Long">
    <article class="hero-slide is-active" data-hero-slide aria-hidden="false">
      <div class="hero-banner-art">
        <img src="assets/images/banners/vinh-long-banner-slide.webp" alt="Banner Đặc sản Vĩnh Long với sầu riêng và trái cây miền Tây" width="1440" height="447" fetchpriority="high">
        <a class="hero-banner-cta-hotspot" href="products.php" aria-label="Khám phá ngay các sản phẩm"></a>
      </div>
    </article>
    <article class="hero-slide hero-editorial-slide" data-hero-slide aria-hidden="true">
      <div class="hero-editorial-inner">
        <div class="hero-editorial-copy">
          <div class="badge bg-warning text-dark mb-3"><i class="fa-solid fa-leaf me-1"></i> ĐẶC SẢN MIỀN TÂY</div>
          <h2>HƯƠNG VỊ <span>VĨNH LONG</span></h2>
          <p>Tinh hoa đặc sản miền Tây – Chất lượng từ quê hương.</p>
          <a class="btn btn-green" href="products.php">KHÁM PHÁ NGAY <i class="fa-solid fa-arrow-right ms-2"></i></a>
        </div>
        <div class="hero-editorial-art">
          <img class="hero-editorial-main" src="assets/images/banners/vinh-long-fruits.webp" alt="Mâm trái cây đặc sản Vĩnh Long" width="1376" height="768" loading="lazy">
          <div class="hero-editorial-inset">
            <img src="assets/images/banners/vinh-long-specialties.webp" alt="Giỏ quà và sản phẩm đặc sản miền Tây" width="1376" height="768" loading="lazy">
          </div>
        </div>
      </div>
    </article>
    <button class="hero-slider-arrow hero-slider-prev" type="button" aria-label="Xem banner trước"><i class="fa-solid fa-chevron-left" aria-hidden="true"></i></button>
    <button class="hero-slider-arrow hero-slider-next" type="button" aria-label="Xem banner tiếp theo"><i class="fa-solid fa-chevron-right" aria-hidden="true"></i></button>
    <div class="hero-slider-dots" role="group" aria-label="Chọn banner">
      <button class="hero-slider-dot is-active" type="button" aria-label="Banner 1" aria-pressed="true"></button>
      <button class="hero-slider-dot" type="button" aria-label="Banner 2" aria-pressed="false"></button>
    </div>
  </section>
  <section class="container home-voucher-section" aria-label="Voucher miễn phí vận chuyển">
    <div class="home-voucher-banner<?= $homeShippingPromotion ? ' is-active' : '' ?>">
      <span class="home-voucher-icon"><i class="fa-solid fa-truck-fast" aria-hidden="true"></i></span>
      <div class="home-voucher-copy">
        <strong><?= $homeShippingPromotion ? 'Voucher miễn phí vận chuyển hôm nay' : 'Ưu đãi miễn phí vận chuyển dịp đặc biệt' ?></strong>
        <p>
          <?php if ($homeShippingPromotion): ?>
            <?= e($homeShippingPromotion['name']) ?>: miễn toàn bộ phí vận chuyển đang áp dụng, tự động sử dụng khi thanh toán.
          <?php else: ?>
            Voucher tự động áp dụng vào ngày lễ, ngày đôi trong tháng và sinh nhật đã lưu trong tài khoản. Không cần nhập mã.
          <?php endif; ?>
        </p>
      </div>
      <a href="cart.php" class="home-voucher-link">Xem ưu đãi <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
    </div>
  </section>
  <section class="section home-categories"><div class="container"><div class="row g-3"><?php foreach(array_slice($categories,0,8) as $i=>$c): ?><div class="col-6 col-md-3"><a class="category-card d-block" href="products.php?category=<?= (int)$c['id'] ?>"><div class="category-icon"><i class="fa-solid <?= ['fa-candy-cane','fa-apple-whole','fa-leaf','fa-cookie-bite','fa-wheat-awn','fa-mug-hot','fa-bottle-droplet','fa-box-open'][$i%8] ?>"></i></div><strong><?= e($c['name']) ?></strong></a></div><?php endforeach; ?></div></div></section>
  <section class="home-product-showcase" aria-label="Sản phẩm đặc sản Vĩnh Long">
    <div class="container">
      <?php foreach($homeSections as $sectionIndex=>$section): ?>
        <?php if(!empty($section['products'])):
          $categoryLink=!empty($section['featured'])
            ? 'products.php'
            : (is_string($section['category'])&&str_contains($section['category'],',')
              ? 'products.php?categories='.rawurlencode($section['category'])
              : 'products.php?category='.(int)$section['category']);
        ?>
          <section class="home-product-section" data-product-section>
            <div class="home-section-heading">
              <div class="home-section-title">
                <span class="leaf-icon"><i class="fa-solid fa-leaf" aria-hidden="true"></i></span>
                <h2><?= e($section['title']) ?></h2>
              </div>
              <a class="home-view-all" href="<?= e($categoryLink) ?>">Xem tất cả <i class="fa-solid fa-angle-right" aria-hidden="true"></i></a>
            </div>
            <div class="home-product-row-wrap">
              <div class="home-product-row" aria-label="<?= e($section['title']) ?>">
                <?php $compactCard=true; foreach($section['products'] as $p): ?>
                  <?php include __DIR__.'/includes/product-card.php'; ?>
                <?php endforeach; ?>
              </div>
            </div>
          </section>
        <?php endif; ?>
      <?php endforeach; ?>
    </div>
  </section>
  <section class="section"><div class="container"><div class="section-title"><h2>Tin tức & kinh nghiệm</h2></div><div class="row g-4"><?php foreach($news as $n):$articleUrl=news_article_url($n)??('news-detail.php?slug='.rawurlencode($n['slug']))?><div class="col-md-4"><article class="news-card"><img class="news-image" src="<?= e(news_image_path($n)) ?>" alt="<?= e($n['title']) ?>"><div><small class="text-muted"><?= date('d/m/Y',strtotime($n['created_at'])) ?></small><h5 class="mt-2"><?= e($n['title']) ?></h5><p><?= e($n['summary']) ?></p><a class="text-success" href="<?= e($articleUrl) ?>"<?= news_article_url($n)?' target="_blank" rel="noopener noreferrer"':'' ?>>Đọc tiếp →</a></div></article></div><?php endforeach; ?></div></div></section>
</main>
<script>
fetch('api/products.php?featured=true&per_page=4&sort=best_selling', {
  headers: { Accept: 'application/json' }
}).then(response => response.json()).then(result => {
  if (!result.success || !Array.isArray(result.data)) return;
  const row = document.querySelector('[data-product-section] .home-product-row');
  if (!row) return;
  row.innerHTML = result.data.map(product => {
    const price = Number(product.current_price).toLocaleString('vi-VN');
    const name = String(product.name).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#039;');
    const image = product.image_url
      ? `<img src="${String(product.image_url).replace(/"/g, '&quot;')}" alt="${String(product.name).replace(/"/g, '&quot;')}" loading="lazy">`
      : '<div class="no-product-image"><i class="fa-solid fa-image"></i><span>Chưa có ảnh</span></div>';
    return `<article class="product-card product-card-compact">
      <div class="image-wrap"><a href="product-detail.php?id=${product.id}">${image}</a></div>
      <div class="product-info">
        <a class="product-name d-block" href="product-detail.php?id=${product.id}">${name}</a>
        <div class="product-card-bottom"><div class="product-price">${price} ₫</div>
          <button class="product-cart-button" type="button" data-add-cart="${product.id}" aria-label="Thêm sản phẩm vào giỏ"><i class="fa-solid fa-cart-shopping"></i></button>
        </div>
      </div>
    </article>`;
  }).join('');
}).catch(() => {});
</script>
<?php require __DIR__.'/includes/footer.php'; ?>
