<?php
declare(strict_types=1);

$base_url = '..';
$page_title = 'Tài liệu API - Đặc Sản Vĩnh Long';
$siteRoot = dirname(dirname((string)($_SERVER['SCRIPT_NAME'] ?? '/api/index.php')));
if ($siteRoot === DIRECTORY_SEPARATOR || $siteRoot === '.') {
    $siteRoot = '';
}
require __DIR__ . '/../includes/header.php';
?>
<style>
  .api-docs { padding: 38px 0 56px; }
  .api-docs h1 { color: #205b35; font-weight: 750; }
  .api-lead { max-width: 760px; color: #667085; }
  .api-card { height: 100%; padding: 20px; border: 1px solid #e4e9e3; border-radius: 12px; background: #fff; }
  .api-method { display: inline-block; min-width: 62px; padding: 4px 8px; border-radius: 5px; background: #e7f5eb; color: #176b36; font-size: .78rem; font-weight: 700; text-align: center; }
  .api-path { display: inline-block; margin: 0 0 12px 8px; color: #26352a; font-family: Consolas, monospace; overflow-wrap: anywhere; }
  .api-card p { color: #667085; }
  .api-sample { overflow: auto; padding: 16px; border-radius: 8px; background: #17231b; color: #e7f4e9; font-size: .86rem; }
  .api-url { display: block; margin: 8px 0 12px; color: #205b35; font-family: Consolas, monospace; font-size: .86rem; overflow-wrap: anywhere; }
  .api-result { min-height: 120px; max-height: 380px; }
  .api-note { padding: 16px; border-left: 4px solid #2b8a48; background: #f2f8f3; }
</style>
<main class="api-docs">
  <div class="container">
    <h1>Tài liệu API</h1>
    <p class="api-lead">Các API REST do website Đặc Sản Vĩnh Long xây dựng, trả dữ liệu JSON và sử dụng trực tiếp dữ liệu MySQL của cửa hàng. Những API yêu cầu tài khoản chỉ trả dữ liệu của người dùng đang đăng nhập.</p>
    <p>
      <a class="btn btn-green me-2" href="<?= e($base_url) ?>/api/postman-collection.json" download>Import Postman Collection</a>
      <a class="btn btn-outline-success" href="<?= e($base_url) ?>/products.php">Mở website mua sắm</a>
    </p>

    <div class="api-note my-4">
      <strong>Base URL:</strong> <code><?= e($siteRoot) ?>/api</code><br>
      <strong>URL đầy đủ trên môi trường hiện tại:</strong>
      <code><?= e((isset($_SERVER['HTTP_HOST']) ? (($_SERVER['HTTPS'] ?? '') === 'on' ? 'https://' : 'http://') . $_SERVER['HTTP_HOST'] : '') . $siteRoot) ?>/api/</code><br>
      <strong>Đăng nhập API:</strong> gọi <code>GET /csrf.php</code>, sau đó <code>POST /auth.php</code> với action <code>login</code>; Postman sẽ lưu cookie phiên để dùng cho giỏ hàng và đơn hàng. Tài khoản kiểm thử dùng tài khoản đã đăng ký trên website.
    </div>

    <h2 class="h4 mt-5 mb-3">Danh mục API</h2>
    <div class="row g-3">
      <div class="col-md-6"><section class="api-card">
        <span class="api-method">GET</span><code class="api-path">/categories.php</code>
        <code class="api-url"><?= e($siteRoot) ?>/api/categories.php</code>
        <p>Lấy danh mục đang hoạt động cùng số sản phẩm.</p>
        <pre class="api-sample mb-0">GET <?= e($siteRoot) ?>/api/categories.php</pre>
      </section></div>
      <div class="col-md-6"><section class="api-card">
        <span class="api-method">GET</span><code class="api-path">/products.php</code>
        <code class="api-url"><?= e($siteRoot) ?>/api/products.php?q=buoi&amp;category=1&amp;sort=price_asc&amp;page=1&amp;per_page=12&amp;on_sale=true</code>
        <p>Lấy danh sách, tìm kiếm, lọc và phân trang sản phẩm.</p>
        <pre class="api-sample mb-0">GET <?= e($siteRoot) ?>/api/products.php?q=buoi&amp;category=1&amp;sort=price_asc&amp;page=1&amp;per_page=12&amp;on_sale=true</pre>
      </section></div>
      <div class="col-md-6"><section class="api-card">
        <span class="api-method">GET</span><code class="api-path">/product.php?id={id}</code>
        <code class="api-url"><?= e($siteRoot) ?>/api/product.php?id=1</code>
        <p>Chi tiết sản phẩm theo ID hoặc <code>?slug={slug}</code>, gồm mô tả và hình ảnh.</p>
        <pre class="api-sample mb-0">GET <?= e($siteRoot) ?>/api/product.php?id=1</pre>
      </section></div>
      <div class="col-md-6"><section class="api-card">
        <span class="api-method">GET</span><code class="api-path">/search-suggestions.php?q={keyword}</code>
        <code class="api-url"><?= e($siteRoot) ?>/api/search-suggestions.php?q=dua</code>
        <p>Gợi ý nhanh được dùng trực tiếp tại ô tìm kiếm trên website.</p>
        <pre class="api-sample mb-0">GET <?= e($siteRoot) ?>/api/search-suggestions.php?q=dua</pre>
      </section></div>
      <div class="col-md-6"><section class="api-card">
        <span class="api-method">GET</span><code class="api-path">/news.php</code>
        <code class="api-url"><?= e($siteRoot) ?>/api/news.php?slug=cach-chon-buoi-nam-roi-ngon</code>
        <p>Danh sách tin đã xuất bản; dùng <code>?slug={slug}</code> để xem chi tiết bài viết.</p>
        <pre class="api-sample mb-0">GET <?= e($siteRoot) ?>/api/news.php?slug=cach-chon-buoi-nam-roi-ngon</pre>
      </section></div>
      <div class="col-md-6"><section class="api-card">
        <span class="api-method">GET</span><code class="api-path">/csrf.php</code>
        <code class="api-url"><?= e($siteRoot) ?>/api/csrf.php</code>
        <p>Lấy token CSRF và lưu cookie phiên trước khi gọi các API thay đổi dữ liệu.</p>
        <pre class="api-sample mb-0">GET <?= e($siteRoot) ?>/api/csrf.php</pre>
      </section></div>
      <div class="col-md-6"><section class="api-card">
        <span class="api-method">GET/POST</span><code class="api-path">/cart.php</code>
        <code class="api-url"><?= e($siteRoot) ?>/api/cart.php</code>
        <p>Xem giỏ hàng; thêm, cập nhật số lượng, xóa sản phẩm hoặc xóa toàn bộ. POST nhận JSON gồm <code>action</code>, <code>product_id</code>, <code>quantity</code>.</p>
        <pre class="api-sample mb-0">GET/POST <?= e($siteRoot) ?>/api/cart.php
{"action":"add","product_id":1,"quantity":2}</pre>
      </section></div>
      <div class="col-md-6"><section class="api-card">
        <span class="api-method">POST</span><code class="api-path">/checkout.php</code>
        <code class="api-url"><?= e($siteRoot) ?>/api/checkout.php</code>
        <p>Tạo đơn hàng từ giỏ hiện tại, kiểm tra tồn kho, trừ kho và lưu chi tiết đơn; yêu cầu đăng nhập và CSRF.</p>
        <pre class="api-sample mb-0">POST <?= e($siteRoot) ?>/api/checkout.php
{"full_name":"Nguyễn Văn A","phone":"0909000000","address":"Vĩnh Long","payment":"COD"}</pre>
      </section></div>
      <div class="col-md-6"><section class="api-card">
        <span class="api-method">GET/POST</span><code class="api-path">/auth.php</code>
        <code class="api-url"><?= e($siteRoot) ?>/api/auth.php</code>
        <p>Đăng nhập, lấy tài khoản hiện tại hoặc đăng xuất. POST có action <code>login</code>/<code>logout</code> và CSRF token.</p>
        <pre class="api-sample mb-0">GET <?= e($siteRoot) ?>/api/csrf.php
POST <?= e($siteRoot) ?>/api/auth.php</pre>
      </section></div>
      <div class="col-md-6"><section class="api-card">
        <span class="api-method">POST</span><code class="api-path">/register.php</code>
        <code class="api-url"><?= e($siteRoot) ?>/api/register.php</code>
        <p>Đăng ký khách hàng bằng họ tên, email, mật khẩu và ngày sinh tùy chọn; yêu cầu CSRF.</p>
        <pre class="api-sample mb-0">POST <?= e($siteRoot) ?>/api/register.php</pre>
      </section></div>
      <div class="col-md-6"><section class="api-card">
        <span class="api-method">GET/POST</span><code class="api-path">/profile.php</code>
        <code class="api-url"><?= e($siteRoot) ?>/api/profile.php</code>
        <p>Xem hồ sơ hoặc cập nhật ngày sinh tài khoản đang đăng nhập; POST cần CSRF.</p>
        <pre class="api-sample mb-0">GET/POST <?= e($siteRoot) ?>/api/profile.php
{"action":"update_birthday","date_of_birth":"2000-01-01"}</pre>
      </section></div>
      <div class="col-md-6"><section class="api-card">
        <span class="api-method">POST</span><code class="api-path">/coupon.php</code>
        <code class="api-url"><?= e($siteRoot) ?>/api/coupon.php</code>
        <p>Kiểm tra mã giảm giá và tính mức giảm dựa trên tổng tiền hàng; cần CSRF token.</p>
        <pre class="api-sample mb-0">POST <?= e($siteRoot) ?>/api/coupon.php
{"code":"VOUCHER","subtotal":250000}</pre>
      </section></div>
      <div class="col-md-6"><section class="api-card">
        <span class="api-method">GET</span><code class="api-path">/orders.php</code>
        <code class="api-url"><?= e($siteRoot) ?>/api/orders.php</code>
        <p>Lịch sử tối đa 100 đơn hàng của tài khoản hiện tại. Yêu cầu đăng nhập.</p>
        <pre class="api-sample mb-0">GET <?= e($siteRoot) ?>/api/orders.php</pre>
      </section></div>
      <div class="col-md-6"><section class="api-card">
        <span class="api-method">GET</span><code class="api-path">/order.php?code={code}</code>
        <code class="api-url"><?= e($siteRoot) ?>/api/order.php?code=VL...</code>
        <p>Chi tiết đơn hàng và các sản phẩm trong đơn; chỉ chủ đơn hàng xem được.</p>
        <pre class="api-sample mb-0">GET <?= e($siteRoot) ?>/api/order.php?code=VL...</pre>
      </section></div>
      <div class="col-md-6"><section class="api-card">
        <span class="api-method">GET/POST</span><code class="api-path">/tracking.php</code>
        <code class="api-url"><?= e($siteRoot) ?>/api/tracking.php?code=VL...</code>
        <p>Theo dõi trạng thái, lịch sử và tuyến đường giao hàng của đơn đăng nhập. POST dùng để lưu tuyến đường và cần CSRF.</p>
        <pre class="api-sample mb-0">GET <?= e($siteRoot) ?>/api/tracking.php?code=VL...</pre>
      </section></div>
      <div class="col-md-6"><section class="api-card">
        <span class="api-method">GET/PATCH</span><code class="api-path">/admin-orders.php</code>
        <code class="api-url"><?= e($siteRoot) ?>/api/admin-orders.php?q=&amp;status=completed&amp;page=1</code>
        <p>Quản trị xem danh sách/chi tiết đơn, thống kê và cập nhật trạng thái. Yêu cầu tài khoản quản trị.</p>
        <pre class="api-sample mb-0">GET <?= e($siteRoot) ?>/api/admin-orders.php
PATCH <?= e($siteRoot) ?>/api/admin-orders.php
{"id":1,"status":"completed"}</pre>
      </section></div>
    </div>

    <h2 class="h4 mt-5 mb-3">Thử API trực tiếp trên website</h2>
    <div class="api-card">
      <div class="d-flex flex-wrap gap-2 mb-3">
        <button class="btn btn-green" type="button" data-api-test="categories.php">Thử danh mục</button>
        <button class="btn btn-green" type="button" data-api-test="products.php?page=1&amp;per_page=5">Thử sản phẩm</button>
        <button class="btn btn-green" type="button" data-api-test="search-suggestions.php?q=buoi">Thử tìm kiếm</button>
      </div>
      <pre class="api-sample api-result mb-0" id="api-result" aria-live="polite">Chọn một nút để gửi request và xem phản hồi JSON thực tế.</pre>
    </div>

    <h2 class="h4 mt-5 mb-3">Định dạng phản hồi</h2>
    <p class="text-muted">Các API mới như danh mục, sản phẩm, tài khoản, mã giảm giá và đơn hàng dùng cấu trúc dưới đây. API có sẵn trên website như gợi ý tìm kiếm, giỏ hàng và theo dõi đơn giữ thêm các trường riêng để tương thích chức năng hiện tại.</p>
    <pre class="api-sample">{
  "success": true,
  "data": [],
  "meta": { "page": 1, "per_page": 12, "total": 0, "total_pages": 0 }
}</pre>
    <p class="text-muted">Mã lỗi sử dụng HTTP chuẩn: 400 dữ liệu sai, 401 cần đăng nhập, 403 CSRF không hợp lệ, 404 không tìm thấy, 405 sai phương thức, 409 hết hàng.</p>
  </div>
</main>
<script>
const apiRoot = <?= json_encode($siteRoot . '/api/', JSON_UNESCAPED_SLASHES) ?>;
const apiResult = document.getElementById('api-result');
document.querySelectorAll('[data-api-test]').forEach((button) => {
  button.addEventListener('click', async () => {
    apiResult.textContent = 'Đang gửi request...';
    try {
      const response = await fetch(apiRoot + button.dataset.apiTest, {
        headers: { Accept: 'application/json' }
      });
      const body = await response.json();
      apiResult.textContent = JSON.stringify({
        http_status: response.status,
        response: body
      }, null, 2);
    } catch (error) {
      apiResult.textContent = 'Không thể gọi API: ' + error.message;
    }
  });
});
</script>
<?php require __DIR__ . '/../includes/footer.php'; ?>
