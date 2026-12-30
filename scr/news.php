<?php
$base_url='.';$page_title='Tin tức';
require __DIR__.'/includes/header.php';
$news=db()->query(
  "SELECT * FROM news WHERE status='published'
   ORDER BY CASE slug
     WHEN 'kham-pha-dac-san-mien-tay-vinh-long' THEN 0
     WHEN 'cach-chon-buoi-nam-roi-ngon' THEN 1
     WHEN 'huong-vi-keo-dua-truyen-thong' THEN 2
     ELSE 3
   END, created_at DESC"
)->fetchAll();
?>
<main class="section"><div class="container"><div class="section-title"><h2>Tin tức đặc sản Vĩnh Long</h2></div><div class="row g-4"><?php foreach($news as$n):$externalLink=news_article_url($n);$articleUrl=$externalLink??('news-detail.php?slug='.rawurlencode($n['slug']));?><div class="col-md-4"><article class="news-card"><img class="news-image" src="<?= e(news_image_path($n)) ?>" alt="<?= e($n['title']) ?>"><div><small><?= date('d/m/Y',strtotime($n['created_at'])) ?></small><h5 class="mt-2"><a class="text-reset" href="<?= e($articleUrl) ?>"<?php if($externalLink):?> target="_blank" rel="noopener noreferrer"<?php endif;?>><?= e($n['title']) ?></a></h5><p><?= e($n['summary']) ?></p><a class="text-success" href="<?= e($articleUrl) ?>"<?php if($externalLink):?> target="_blank" rel="noopener noreferrer"<?php endif;?>>Đọc tiếp</a></div></article></div><?php endforeach;?></div></div></main>
<?php require __DIR__.'/includes/footer.php'; ?>
