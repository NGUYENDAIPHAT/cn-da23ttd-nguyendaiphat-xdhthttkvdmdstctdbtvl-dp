<?php
require_once __DIR__.'/includes/functions.php';
$slug=trim($_GET['slug']??'');$stmt=db()->prepare('SELECT * FROM news WHERE slug=? AND status=\'published\'');$stmt->execute([$slug]);$n=$stmt->fetch();
$externalLink=$n ? news_article_url($n) : null;
if($externalLink){header('Location: '.$externalLink, true, 302);exit;}
$base_url='.';$page_title=$n['title']??'Tin tức';require __DIR__.'/includes/header.php';
if(!$n){echo '<main class="section"><div class="container"><h3>Không tìm thấy bài viết.</h3></div></main>';require __DIR__.'/includes/footer.php';exit;}
?>
<main class="section"><div class="container" style="max-width:900px"><h1><?= e($n['title']) ?></h1><p class="text-muted"><?= date('d/m/Y',strtotime($n['created_at'])) ?> · <?= e($n['author']) ?></p><img class="w-100 rounded mb-4" src="<?= e(news_image_path($n)) ?>" alt="<?= e($n['title']) ?>"><p class="lead"><?= e($n['summary']) ?></p><div><?= nl2br(e($n['content'])) ?></div></div></main>
<?php require __DIR__.'/includes/footer.php'; ?>
