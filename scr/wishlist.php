<?php
$base_url='.';$page_title='Sản phẩm yêu thích';
require __DIR__.'/includes/functions.php';
if(empty($_SESSION['user'])){header('Location: login.php');exit;}
require __DIR__.'/includes/header.php';
?>
<main class="section"><div class="container"><h2>Sản phẩm yêu thích</h2><div class="alert alert-light mt-3">Danh sách yêu thích của tài khoản đang trống.</div></div></main>
<?php require __DIR__.'/includes/footer.php'; ?>
