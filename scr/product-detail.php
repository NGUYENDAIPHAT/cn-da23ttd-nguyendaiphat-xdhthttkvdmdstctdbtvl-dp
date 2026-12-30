<?php
require_once __DIR__ . '/includes/functions.php';
$id=(int)($_GET['id']??0);$stmt=db()->prepare("SELECT p.*,c.name category_name,b.name brand_name,s.business_name supplier_company,(SELECT image_url FROM product_images pi WHERE pi.product_id=p.id AND pi.is_primary=1 LIMIT 1) image_url FROM products p JOIN categories c ON c.id=p.category_id LEFT JOIN brands b ON b.id=p.brand_id LEFT JOIN sellers s ON s.id=p.seller_id WHERE p.id=? AND ".seller_public_product_condition('p'));$stmt->execute([$id]);$p=$stmt->fetch();
if(!$p){http_response_code(404);$base_url='.';$page_title='Không tìm thấy sản phẩm';require __DIR__.'/includes/header.php';echo '<main class="section"><div class="container"><h3>Không tìm thấy sản phẩm.</h3></div></main>';require __DIR__.'/includes/footer.php';exit;}
$detail=db()->prepare('SELECT * FROM product_details WHERE product_id=?');$detail->execute([$id]);$details=$detail->fetch()?:[];
$images=db()->prepare('SELECT * FROM product_images WHERE product_id=? AND image_url IS NOT NULL AND image_url<>\'\' ORDER BY is_primary DESC,sort_order');$images->execute([$id]);$gallery=$images->fetchAll();
$related=db()->prepare("SELECT p.*,(SELECT pi.image_url FROM product_images pi WHERE pi.product_id=p.id AND pi.is_primary=1 ORDER BY pi.sort_order LIMIT 1) image_url FROM products p WHERE p.category_id=? AND p.id<>? AND p.status='active' AND ".seller_public_product_condition('p')." LIMIT 4");$related->execute([$p['category_id'],$id]);$relatedProducts=$related->fetchAll();
$base_url='.';$page_title=$p['name'].' - Đặc Sản Vĩnh Long';
require __DIR__.'/includes/header.php';
$currentPrice=(float)($p['sale_price']?:$p['price']);
$canBuy=$p['status']==='active'&&$p['stock']>0;
?>
<main class="product-detail-page">
  <div class="container">
    <nav aria-label="breadcrumb" class="detail-breadcrumb">
      <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="index.php">Trang chủ</a></li>
        <li class="breadcrumb-item"><a href="products.php?category=<?= (int)$p['category_id'] ?>"><?= e($p['category_name']) ?></a></li>
        <li class="breadcrumb-item active" aria-current="page"><?= e($p['name']) ?></li>
      </ol>
    </nav>

    <section class="detail-product-grid">
      <div class="detail-gallery">
        <div class="detail-image">
          <?php if(!empty($gallery)):?>
            <img id="mainImage" src="<?= e($gallery[0]['image_url']) ?>" alt="<?= e($p['name']) ?>" fetchpriority="high">
          <?php else:?>
            <div class="no-detail-image" role="img" aria-label="Chưa có hình ảnh cho <?= e($p['name']) ?>"><i class="fa-solid fa-image"></i><strong>Chưa có hình ảnh phù hợp</strong></div>
          <?php endif;?>
        </div>
        <?php if(count($gallery)>1):?>
          <div class="detail-thumbs thumbs" aria-label="Hình ảnh sản phẩm">
            <?php foreach($gallery as$i=>$image):?>
              <button type="button" class="<?= $i===0?'active':'' ?>" aria-label="Hình <?= $i+1 ?> của <?= e($p['name']) ?>">
                <img src="<?= e($image['image_url']) ?>" alt="<?= e($p['name'].' '.$i) ?>" loading="lazy">
              </button>
            <?php endforeach;?>
          </div>
        <?php endif;?>
      </div>

      <div class="detail-summary">
        <div class="detail-kicker"><i class="fa-solid fa-seedling"></i> Đặc sản Vĩnh Long</div>
        <h1><?= e($p['name']) ?></h1>
        <div class="detail-meta">
          <span class="detail-rating"><i class="fa-solid fa-star"></i> <?= number_format((float)$p['rating'],1) ?></span>
          <span><?= (int)$p['sold_count'] ?> đã bán</span>
          <span class="detail-sku">SKU: <?= e($p['sku']) ?></span>
        </div>
        <div class="detail-price-box">
          <strong class="detail-current-price"><?= money($currentPrice) ?><?php $detailUnit=product_unit_label(array_merge($p,$details)); if($detailUnit): ?>/<span><?= e($detailUnit) ?></span><?php endif; ?></strong>
          <?php if(!empty($p['sale_price'])&&$p['sale_price']<$p['price']):?>
            <del><?= money((float)$p['price']) ?></del>
            <span class="detail-discount">-<?= round((1-$p['sale_price']/$p['price'])*100) ?>%</span>
          <?php endif;?>
        </div>
        <p class="detail-short-description"><?= e($p['short_description'] ?: $p['name']) ?></p>
        <dl class="detail-facts">
          <div><dt>Danh mục</dt><dd><a href="products.php?category=<?= (int)$p['category_id'] ?>"><?= e($p['category_name']) ?></a></dd></div>
          <div><dt>Xuất xứ</dt><dd><?= e($p['origin'] ?: 'Vĩnh Long') ?></dd></div>
          <div><dt>Thương hiệu</dt><dd><?= e($p['brand_name'] ?? 'Vĩnh Long OCOP') ?></dd></div>
          <?php if(!empty($p['supplier_company'])):?><div><dt>Công ty cung cấp</dt><dd><?= e($p['supplier_company']) ?></dd></div><?php endif;?>
          <?php if(!empty($details['weight'])):?><div><dt>Quy cách</dt><dd><?= e(strip_tags($details['weight'])) ?></dd></div><?php endif;?>
        </dl>
        <div class="detail-stock <?= $canBuy?'is-in-stock':'is-out-of-stock' ?>">
          <i class="fa-solid <?= $canBuy?'fa-circle-check':'fa-circle-xmark' ?>"></i>
          <?= $canBuy?'Còn hàng':($p['status']==='inactive'?'Sản phẩm tạm ngưng kinh doanh':'Hết hàng') ?>
        </div>
        <div class="detail-buy-row">
          <div class="detail-quantity qty" aria-label="Số lượng">
            <button type="button" data-qty-change="-1" aria-label="Giảm số lượng">−</button>
            <input id="qty" value="1" min="1" max="<?= (int)($p['stock']>0?$p['stock']:1) ?>" aria-label="Số lượng">
            <button type="button" data-qty-change="1" aria-label="Tăng số lượng">+</button>
          </div>
          <button class="btn detail-add-cart" type="button" data-add-detail="<?= (int)$p['id'] ?>" <?= !$canBuy?'disabled':'' ?>>
            <i class="fa-solid fa-cart-plus"></i> Thêm vào giỏ
          </button>
          <a class="btn detail-buy-now" href="<?= $canBuy?'checkout.php?buy_now='.(int)$p['id']:'#' ?>" <?= !$canBuy?'aria-disabled="true"':'' ?>>Mua ngay</a>
        </div>
      </div>
    </section>

    <section class="detail-content">
      <div class="detail-tabs" role="tablist" aria-label="Thông tin sản phẩm">
        <button type="button" class="active" role="tab" aria-selected="true" data-detail-tab="#detail-description">Mô tả sản phẩm</button>
        <button type="button" role="tab" aria-selected="false" data-detail-tab="#detail-specifications">Thông tin chi tiết</button>
        <button type="button" role="tab" aria-selected="false" data-detail-tab="#detail-storage">Sử dụng & bảo quản</button>
      </div>
      <div class="detail-tab-panels">
        <article id="detail-description" class="detail-tab-panel active">
          <h2>Mô tả sản phẩm</h2>
          <div><?= nl2br(e($p['description'] ?: $p['short_description'] ?: 'Thông tin mô tả đang được cập nhật.')) ?></div>
        </article>
        <article id="detail-specifications" class="detail-tab-panel">
          <h2>Thông tin chi tiết</h2>
          <dl class="detail-spec-table">
            <div><dt>Danh mục</dt><dd><?= e($p['category_name']) ?></dd></div>
            <div><dt>Xuất xứ</dt><dd><?= e($p['origin'] ?: 'Vĩnh Long') ?></dd></div>
            <div><dt>Thương hiệu</dt><dd><?= e($p['brand_name'] ?? 'Vĩnh Long OCOP') ?></dd></div>
            <div><dt>SKU</dt><dd><?= e($p['sku']) ?></dd></div>
            <?php if(!empty($details['weight'])):?><div><dt>Quy cách</dt><dd><?= e(strip_tags($details['weight'])) ?></dd></div><?php endif;?>
            <?php if(!empty($details['ingredients'])):?><div><dt>Thành phần</dt><dd><?= e($details['ingredients']) ?></dd></div><?php endif;?>
          </dl>
        </article>
        <article id="detail-storage" class="detail-tab-panel">
          <h2>Sử dụng & bảo quản</h2>
          <p><?= e($details['usage_guide'] ?: 'Sử dụng và bảo quản theo hướng dẫn trên bao bì sản phẩm.') ?></p>
          <?php if(!empty($details['storage_guide'])):?><p><strong>Bảo quản:</strong> <?= e($details['storage_guide']) ?></p><?php endif;?>
        </article>
      </div>
    </section>

    <?php if(!empty($relatedProducts)):?>
      <section class="detail-related">
        <div class="section-title"><h2>Sản phẩm liên quan</h2></div>
        <div class="detail-related-grid">
          <?php $compactCard=true; foreach($relatedProducts as$p):?><div><?php include __DIR__.'/includes/product-card.php';?></div><?php endforeach;?>
        </div>
      </section>
    <?php endif;?>
  </div>
</main>
<script>
const detailProductId=document.querySelector('[data-add-detail]')?.dataset.addDetail;
if(detailProductId){
  fetch(`api/product.php?id=${encodeURIComponent(detailProductId)}`,{headers:{Accept:'application/json'}})
    .then(response=>response.json())
    .then(result=>{
      if(!result.success)return;
      document.dispatchEvent(new CustomEvent('product-detail-loaded',{detail:result.data}));
    })
    .catch(()=>{});
}
const detailQty=document.getElementById('qty');
if(detailQty){
  document.querySelectorAll('[data-qty-change]').forEach(button=>{
    button.addEventListener('click',()=>{
      const max=parseInt(detailQty.max||1,10);
      const next=Math.max(1,Math.min(max,(parseInt(detailQty.value||1,10)||1)+parseInt(button.dataset.qtyChange,10)));
      detailQty.value=next;
    });
  });
}
document.querySelector('[data-add-detail]')?.addEventListener('click',async function(){
  if(this.disabled)return;
  const form=new FormData();
  form.append('action','add');
  form.append('product_id',this.dataset.addDetail);
  form.append('quantity',detailQty?.value||'1');
  const response=await fetch('api/cart.php',{method:'POST',body:form});
  const data=await response.json();
  if(data.success){
    showToast(data.message);
    document.querySelectorAll('.cart-link b').forEach(el=>el.textContent=data.count);
  }else if(data.login_required){
    if(window.confirm(data.message+'\n\nChuyển đến trang đăng nhập?')){
      window.location.href='login.php?redirect=cart.php';
    }
  }else{
    alert(data.message);
  }
});
document.querySelectorAll('.detail-thumbs button').forEach(button=>{
  button.addEventListener('click',()=>{
    const image=button.querySelector('img');
    const main=document.getElementById('mainImage');
    if(image&&main){
      main.src=image.src;
      document.querySelectorAll('.detail-thumbs button').forEach(item=>item.classList.remove('active'));
      button.classList.add('active');
    }
  });
});
document.querySelectorAll('[data-detail-tab]').forEach(button=>{
  button.addEventListener('click',()=>{
    document.querySelectorAll('[data-detail-tab]').forEach(item=>{
      item.classList.remove('active');
      item.setAttribute('aria-selected','false');
    });
    document.querySelectorAll('.detail-tab-panel').forEach(panel=>panel.classList.remove('active'));
    button.classList.add('active');
    button.setAttribute('aria-selected','true');
    document.querySelector(button.dataset.detailTab)?.classList.add('active');
  });
});
</script>
<?php require __DIR__.'/includes/footer.php'; ?>
