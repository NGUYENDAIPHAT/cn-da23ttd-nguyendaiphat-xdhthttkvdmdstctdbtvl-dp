<?php
declare(strict_types=1);

require_once __DIR__ . '/common.php';
api_require_method(['GET']);

$slug = $_GET['slug'] ?? null;
if ($slug !== null && (!is_string($slug) || strlen($slug) > 240)) {
    api_json_response(['success' => false, 'message' => 'slug bài viết không hợp lệ.'], 400);
}

if (is_string($slug) && $slug !== '') {
    $statement = db()->prepare(
        'SELECT id,title,slug,summary,content,image,author,created_at
         FROM news WHERE slug=? AND status=\'published\' LIMIT 1'
    );
    $statement->execute([$slug]);
    $article = $statement->fetch();
    if (!$article) {
        api_json_response(['success' => false, 'message' => 'Không tìm thấy bài viết.'], 404);
    }

    $article['id'] = (int)$article['id'];
    $article['image'] = news_image_path($article);
    api_json_response(['success' => true, 'data' => $article]);
}

$statement = db()->query(
    'SELECT id,title,slug,summary,image,author,created_at
     FROM news WHERE status=\'published\'
     ORDER BY CASE slug
       WHEN \'kham-pha-dac-san-mien-tay-vinh-long\' THEN 0
       WHEN \'cach-chon-buoi-nam-roi-ngon\' THEN 1
       WHEN \'huong-vi-keo-dua-truyen-thong\' THEN 2
       ELSE 3
     END,created_at DESC'
);
$articles = array_map(static function (array $article): array {
    $article['id'] = (int)$article['id'];
    $article['image'] = news_image_path($article);
    return $article;
}, $statement->fetchAll());

api_json_response([
    'success' => true,
    'data' => $articles,
    'meta' => ['total' => count($articles)],
]);
