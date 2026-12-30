<?php
$base_url='.';$page_title='Liên hệ';
require __DIR__.'/includes/functions.php';
$message='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 if(!verify_csrf())$message='Phiên làm việc không hợp lệ.';
 else{$name=trim($_POST['full_name']??'');$email=trim($_POST['email']??'');$phone=trim($_POST['phone']??'');$content=trim($_POST['message']??'');if($name&&$content){db()->prepare('INSERT INTO contacts(full_name,email,phone,message) VALUES(?,?,?,?)')->execute([$name,$email,$phone,$content]);$message='Cảm ơn bạn đã liên hệ. Chúng tôi sẽ phản hồi sớm.';}else{$message='Vui lòng nhập họ tên và nội dung.';}}
}
require __DIR__.'/includes/header.php';
?>
<main class="section"><div class="container"><div class="row g-4"><div class="col-md-5"><h2>Liên hệ chúng tôi</h2><p>Hotline: 0397923776</p><p>Email: hello@dacsanvinhlong.vn</p><p>Địa chỉ: Vĩnh Long, Việt Nam</p></div><div class="col-md-7"><div class="filter-box"><?php if($message):?><div class="alert alert-info"><?= e($message) ?></div><?php endif;?><form method="post"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><div class="row g-3"><div class="col-md-6"><label class="form-label">Họ tên</label><input class="form-control" name="full_name" required></div><div class="col-md-6"><label class="form-label">Email</label><input class="form-control" type="email" name="email"></div><div class="col-12"><label class="form-label">Số điện thoại</label><input class="form-control" name="phone"></div><div class="col-12"><label class="form-label">Nội dung</label><textarea class="form-control" name="message" rows="5" required></textarea></div><div class="col-12"><button class="btn btn-green">Gửi liên hệ</button></div></div></form></div></div></div></div></main>
<?php require __DIR__.'/includes/footer.php'; ?>
