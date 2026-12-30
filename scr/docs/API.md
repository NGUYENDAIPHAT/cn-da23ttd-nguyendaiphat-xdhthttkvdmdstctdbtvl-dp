# Báo cáo tổng quan và API - Website Đặc Sản Vĩnh Long

> Hướng dẫn cài đặt mới nhất nằm ở [setup/README.md](../../setup/README.md). Các bước import SQL ở mục 1.4 và 9.4 mô tả quá trình phát triển, không cần làm khi dùng `setup/database/dacsanvinhlong_mau.sql`.

## 1. Tổng quan dự án

Website Đặc Sản Vĩnh Long là website thương mại điện tử giới thiệu và bán đặc sản, nông sản. Khách hàng có thể xem và tìm sản phẩm, quản lý giỏ hàng, đặt hàng, theo dõi đơn và đọc tin tức. Nhân viên quản trị có khu vực riêng để theo dõi hoạt động cửa hàng, sản phẩm, khách hàng, đơn hàng và hóa đơn.

Ứng dụng hiện là PHP server-rendered: các trang PHP vừa xử lý nghiệp vụ vừa dựng giao diện HTML; một số thao tác giao diện gọi API JSON bằng JavaScript. Các API trong `api/` dùng chung database của website, không phải một dịch vụ độc lập và cũng không có nghĩa toàn bộ giao diện đã chuyển sang kiến trúc API.

### 1.1 Công nghệ và cấu trúc

| Thành phần | Vai trò |
|---|---|
| PHP | Xử lý trang, session, nghiệp vụ và API |
| MySQL | Lưu tài khoản, danh mục, sản phẩm, giỏ hàng, đơn hàng và nội dung |
| PDO | Kết nối MySQL và thực thi truy vấn có tham số |
| HTML, CSS, JavaScript | Giao diện website và tương tác phía trình duyệt |
| Bootstrap 5, Font Awesome | Thư viện giao diện được nạp từ CDN |
| PHP session/cookie | Duy trì đăng nhập và giỏ hàng của người dùng |

Mã nguồn giao diện nằm ở thư mục gốc; API và phần dùng chung lần lượt ở `api/` và `includes/`. Cấu hình database được nạp bởi `config/database.php`; cấu hình kết nối thật không nên đưa vào báo cáo hoặc chia sẻ công khai. Bản cấu trúc database ban đầu nằm tại `database/dac_san_vinh_long.sql`; các tệp `database/migration_*.sql` bổ sung những thay đổi schema cho chức năng mở rộng.

### 1.2 Chức năng theo vai trò

| Vai trò | Chức năng chính | Trang/luồng trong website |
|---|---|---|
| Khách chưa đăng nhập | Xem trang chủ, danh mục, sản phẩm, chi tiết sản phẩm và tin tức; tìm kiếm; đăng ký/đăng nhập | `index.php`, `products.php`, `product-detail.php`, `news.php`, `news-detail.php`, `register.php`, `login.php` |
| Khách hàng đã đăng nhập | Quản lý tài khoản, giỏ hàng và yêu thích; áp dụng voucher; thanh toán; xem đơn, hóa đơn và theo dõi giao hàng | `account.php`, `cart.php`, `checkout.php`, `wishlist.php`, `order-detail.php`, `invoice.php`, `track-order.php` |
| Quản trị viên | Xem thống kê; quản lý sản phẩm, danh mục, khách hàng, đơn hàng và hóa đơn | `admin/dashboard.php`, `admin/products.php`, `admin/categories.php`, `admin/customers.php`, `admin/orders.php`, `admin/invoices.php` |

Luồng mua hàng hiện tại: khách chọn sản phẩm → thêm vào giỏ → đăng nhập → nhập thông tin nhận hàng và chọn COD hoặc chuyển khoản → website kiểm tra tồn kho, tính phí/voucher và tạo đơn trong transaction database. Thanh toán chuyển khoản hiển thị thông tin VietQR theo cấu hình; đây không phải tích hợp cổng thanh toán tự xác nhận giao dịch. Trang theo dõi hiển thị trạng thái, lịch sử và tuyến đường dự kiến/lưu trong hệ thống; không nên mô tả là GPS trực tiếp.

### 1.3 Các nhóm dữ liệu chính

Schema nền có 19 bảng, chia theo nhóm nghiệp vụ:

- **Tài khoản và phân quyền:** `roles`, `users`.
- **Danh mục và sản phẩm:** `categories`, `brands`, `products`, `product_details`, `product_images`.
- **Giỏ hàng:** `carts`, `cart_items`.
- **Đặt hàng và thanh toán:** `orders`, `order_details`, `payments`.
- **Tương tác và khuyến mãi:** `reviews`, `wishlists`, `coupons`.
- **Nội dung và cấu hình cửa hàng:** `news`, `banners`, `contacts`, `settings`.

Các migration bổ sung trường/bảng phục vụ voucher và ngày sinh, hóa đơn, lịch sử trạng thái đơn, thông tin tuyến giao hàng và SMS. Cần áp dụng schema cùng migration tương ứng trước khi dùng các chức năng phụ thuộc vào chúng; dữ liệu mẫu trong SQL chỉ phục vụ khởi tạo/kiểm thử.

### 1.4 Chạy dự án ở môi trường local

1. Dùng PHP 8 trở lên với MySQL/MariaDB; bật PDO MySQL và các extension PHP cần thiết cho mã nguồn (bao gồm `mbstring`).
2. Tạo database MySQL, import `database/dac_san_vinh_long.sql`, sau đó áp dụng các migration cần thiết cho schema đang chạy.
3. Tạo cấu hình local theo mẫu `config/database.hosting.example.php` với thông tin database trên máy; không chép mật khẩu thật vào README.
4. Đặt dự án trong document root của máy chủ PHP/Apache (ví dụ XAMPP) và truy cập `http://localhost/dacsanvinhlong/`.
5. Mở `http://localhost/dacsanvinhlong/api/index.php` để xem tài liệu API; Postman Collection ở `api/postman-collection.json`.

Đường dẫn `base_url` trong Postman mặc định theo ví dụ XAMPP ở trên. Khi đổi tên thư mục hoặc triển khai domain, cập nhật `base_url` theo địa chỉ cài đặt thực tế. Chức năng cần tài khoản bên ngoài (ví dụ SMS) hoặc thông tin thanh toán cần cấu hình riêng trước khi sử dụng.

## 2. Mục tiêu và phạm vi API

Các API dưới đây do dự án tự viết, trả dữ liệu JSON và nằm trong thư mục `api/`. Một số route có sẵn từ trước đang được giao diện sử dụng; các route còn lại bổ sung cách truy cập JSON cho chức năng tương ứng. Tất cả đều sử dụng kết nối database hiện tại của website.

Tài liệu API có thể xem trực tiếp tại:

- Trang tài liệu trên local: `http://localhost/dacsanvinhlong/api/index.php`
- Postman Collection: `api/postman-collection.json`
- API Base URL mặc định: `http://localhost/dacsanvinhlong/api`

Khi chạy trên domain hoặc thư mục khác, thay phần `http://localhost/dacsanvinhlong` bằng địa chỉ website tương ứng.

## 3. Phân loại API: tự viết, có sẵn và đang được gọi

### 3.1 API tự viết/bổ sung trong phần API này

Các endpoint sau được xây dựng để cung cấp giao diện REST/JSON cho các chức năng hiện có:

| Endpoint | Chức năng |
|---|---|
| `GET /csrf.php` | Cấp CSRF token cho request ghi dữ liệu |
| `GET /categories.php` | Danh sách danh mục và số sản phẩm |
| `GET /products.php` | Danh sách, tìm kiếm, lọc và phân trang sản phẩm |
| `GET /product.php` | Chi tiết sản phẩm theo ID hoặc slug |
| `GET /news.php` | Danh sách tin tức; có thể lấy chi tiết theo slug |
| `GET, POST /auth.php` | Đăng nhập, xem tài khoản hiện tại, đăng xuất |
| `POST /register.php` | Đăng ký tài khoản khách hàng |
| `GET, POST /profile.php` | Xem hồ sơ, cập nhật ngày sinh |
| `POST /coupon.php` | Kiểm tra mã giảm giá và tính mức giảm |
| `GET /orders.php` | Lịch sử đơn hàng của tài khoản hiện tại |
| `GET /order.php` | Chi tiết đơn hàng thuộc tài khoản hiện tại |

`api/common.php` là helper nội bộ để kiểm tra HTTP method, đọc JSON/form body, trả JSON và kiểm tra CSRF. Đây không phải endpoint để gửi request.

### 3.2 API đã có sẵn trong source trước phần mở rộng này

| Endpoint | Trạng thái | Chức năng |
|---|---|---|
| `GET /search-suggestions.php?q=...` | API đã có; giao diện tìm kiếm đang gọi | Gợi ý nhanh sản phẩm |
| `GET, POST /cart.php` | API đã có; được mở rộng GET và nhận JSON body | Xem và thao tác giỏ hàng |
| `GET, POST /tracking.php` | API đã có; giao diện theo dõi đơn đang gọi | Lấy trạng thái, lịch sử và lưu tuyến giao hàng |

Các API này đều là route PHP trong source của website; không phải endpoint của một nhà cung cấp API bên ngoài.

### 3.3 API nào được giao diện gọi trực tiếp?

- Ô tìm kiếm trong header gọi `api/search-suggestions.php` để hiển thị gợi ý sản phẩm.
- Các nút thêm/cập nhật/xóa giỏ gọi `api/cart.php`.
- Trang theo dõi giao hàng gọi `api/tracking.php`.
- Trang tài liệu API có nút thử trực tiếp `categories.php`, `products.php` và `search-suggestions.php`.
- Các API mới còn lại có thể gọi bằng Postman hoặc tích hợp vào frontend sau này. Các trang PHP hiện tại vẫn có thể truy vấn database trực tiếp để render HTML; việc có API không đồng nghĩa toàn bộ giao diện đã chuyển sang tải dữ liệu bằng API.

### 3.4 Những file đã thêm hoặc cập nhật

- Thêm `api/common.php` để dùng chung response JSON, kiểm tra method, đọc request body và xác thực CSRF.
- Thêm các endpoint `api/csrf.php`, `api/categories.php`, `api/products.php`, `api/product.php`, `api/news.php`, `api/auth.php`, `api/register.php`, `api/profile.php`, `api/coupon.php`, `api/orders.php` và `api/order.php`.
- Cập nhật `api/cart.php`: bổ sung GET để đọc giỏ; hỗ trợ POST JSON bên cạnh form body; chuẩn hóa kiểm tra dữ liệu, tồn kho và lỗi HTTP. FormData mà website hiện gọi tiếp tục được hỗ trợ.
- Thêm `api/index.php` làm trang tài liệu API, có nút chạy thử một số GET endpoint trên website.
- Thêm `api/postman-collection.json` với các request mẫu cho API công khai và API cần session đăng nhập.
- Cập nhật `includes/footer.php` để người xem mở tài liệu API từ website.
- Cập nhật `.htaccess` để chỉ cho phép tải công khai file Postman Collection JSON đã định danh; các file JSON khác vẫn theo luật chặn hiện có.

## 4. Quy ước chung

- Dữ liệu request/response dùng UTF-8.
- API mới thường trả JSON có dạng:

```json
{
  "success": true,
  "data": [],
  "meta": {
    "total": 0
  }
}
```

- Một số API đã có giao diện sử dụng giữ nguyên response shape hiện tại để không làm hỏng frontend, ví dụ gợi ý tìm kiếm, giỏ hàng và theo dõi đơn.
- Các lỗi dùng HTTP status phù hợp, thường gặp:
  - `200`: request thành công.
  - `201`: đăng ký thành công.
  - `400`: tham số hoặc body không hợp lệ.
  - `401`: cần đăng nhập hoặc thông tin đăng nhập sai.
  - `403`: CSRF token không hợp lệ.
  - `404`: không tìm thấy tài nguyên hoặc tài nguyên không thuộc tài khoản hiện tại.
  - `405`: HTTP method không được endpoint hỗ trợ.
  - `409`: email đã tồn tại hoặc sản phẩm hết hàng.
  - `422`: voucher không hợp lệ hoặc dữ liệu không vượt qua quy tắc nghiệp vụ.
  - `500`: lỗi máy chủ/database.

## 5. Chi tiết từng API

### 5.1 Lấy CSRF token

**Method:** `GET`  
**URL:** `/api/csrf.php`  
**Đăng nhập:** Không

Dùng trước các request POST có kiểm tra CSRF. Client phải giữ cookie session nhận từ response và gửi lại cookie cùng token.

**Request:**

```http
GET /dacsanvinhlong/api/csrf.php
```

**Response thành công:**

```json
{
  "success": true,
  "csrf_token": "TOKEN_DUOC_CAP"
}
```

Với JSON body, gửi token qua header `X-CSRF-Token`. Với form body, có thể gửi trường `csrf`.

### 5.2 Danh mục sản phẩm

**Method:** `GET`  
**URL:** `/api/categories.php`  
**Đăng nhập:** Không

Trả danh sách danh mục đang hoạt động, ID danh mục cha và số sản phẩm còn hoạt động.

**Ví dụ:**

```http
GET /dacsanvinhlong/api/categories.php
```

**Response mẫu:**

```json
{
  "success": true,
  "data": [
    {
      "id": 1,
      "parent_id": null,
      "name": "Bánh kẹo đặc sản",
      "slug": "banh-keo-dac-san",
      "image": null,
      "product_count": 26
    }
  ],
  "meta": {
    "total": 15
  }
}
```

### 5.3 Danh sách, tìm kiếm và lọc sản phẩm

**Method:** `GET`  
**URL:** `/api/products.php`  
**Đăng nhập:** Không

| Query parameter | Bắt buộc | Ý nghĩa |
|---|---:|---|
| `page` | Không | Trang, mặc định `1` |
| `per_page` | Không | Số sản phẩm/trang, mặc định `12`, tối đa `50` |
| `q` | Không | Tìm theo tên hoặc mô tả, tối đa 100 ký tự |
| `category` | Không | ID danh mục |
| `on_sale` | Không | `true`/`1` để chỉ lấy sản phẩm đang giảm giá; `false`/`0` để không áp bộ lọc giảm giá |
| `sort` | Không | `newest`, `price_asc`, `price_desc`, `best_selling`; mặc định `newest` |

**Ví dụ:**

```http
GET /dacsanvinhlong/api/products.php?q=buoi&category=2&sort=price_asc&page=1&per_page=12&on_sale=true
```

Mỗi sản phẩm có thông tin như ID, tên, slug, SKU, danh mục, giá gốc, giá khuyến mãi, giá hiện tại, tồn kho và ảnh chính.

**Response mẫu rút gọn:**

```json
{
  "success": true,
  "data": [
    {
      "id": 65,
      "category_id": 1,
      "name": "Bánh quy khoai lang Nhật Ngọc 200g",
      "slug": "banh-quy-khoai-lang-nhat-ngoc-200g",
      "price": 70000,
      "sale_price": null,
      "current_price": 70000,
      "stock": 99,
      "image_url": "/img/sanpham/banh-quy-khoai-lang-nhat-ngoc-200g.png"
    }
  ],
  "meta": {
    "page": 1,
    "per_page": 12,
    "total": 176,
    "total_pages": 15
  }
}
```

### 5.4 Chi tiết sản phẩm

**Method:** `GET`  
**URL:** `/api/product.php`  
**Đăng nhập:** Không

Phải truyền đúng một định danh sản phẩm bằng `id` hoặc `slug`.

```http
GET /dacsanvinhlong/api/product.php?id=1
GET /dacsanvinhlong/api/product.php?slug=keo-dua-truyen-thong
```

Response chứa mô tả, giá, tồn kho, danh mục, ảnh chính và danh sách ảnh. Trả `400` nếu thiếu/sai định danh, `404` nếu sản phẩm không tồn tại hoặc không hoạt động.

### 5.5 Gợi ý tìm kiếm

**Method:** `GET`  
**URL:** `/api/search-suggestions.php?q={keyword}`  
**Đăng nhập:** Không  
**Nguồn:** API đã có, đang được gọi bởi ô tìm kiếm trên website.

Chỉ trả tối đa 8 kết quả; từ khóa tối đa 100 ký tự. Nếu từ khóa rỗng, trả danh sách rỗng.

```http
GET /dacsanvinhlong/api/search-suggestions.php?q=dua
```

Response hiện hữu dùng key `products` thay vì chuẩn chung `data`:

```json
{
  "products": [
    {
      "id": 1,
      "name": "Kẹo dừa truyền thống",
      "price": 45000,
      "sale_price": 38250,
      "current_price": 38250,
      "stock": 20,
      "image_url": "/img/imgbanhkeo/keoduatruyenthong.jpg"
    }
  ]
}
```

### 5.6 Tin tức

**Method:** `GET`  
**URL:** `/api/news.php`  
**Đăng nhập:** Không

- Không truyền query: trả danh sách bài viết có trạng thái đã xuất bản.
- Truyền `slug`: trả nội dung chi tiết của bài tương ứng.

```http
GET /dacsanvinhlong/api/news.php
GET /dacsanvinhlong/api/news.php?slug=cach-chon-buoi-nam-roi-ngon
```

### 5.7 Đăng ký

**Method:** `POST`  
**URL:** `/api/register.php`  
**Đăng nhập:** Không  
**CSRF:** Có

Gọi `GET /api/csrf.php` trước, giữ cookie session và gửi token trong header.

```http
POST /dacsanvinhlong/api/register.php
Content-Type: application/json
X-CSRF-Token: TOKEN_DUOC_CAP
```

```json
{
  "full_name": "Nguyen Van A",
  "email": "nguyenvana@example.com",
  "phone": "0900000000",
  "date_of_birth": "2000-01-01",
  "password": "matkhau123",
  "confirm_password": "matkhau123"
}
```

Ngày sinh có thể là chuỗi rỗng nếu không muốn khai báo. Mật khẩu tối thiểu 6 ký tự. Đăng ký thành công trả `201`; email đã được sử dụng trả `409`.

### 5.8 Đăng nhập, xem tài khoản và đăng xuất

**URL:** `/api/auth.php`

| Method | Chức năng | Quyền |
|---|---|---|
| `GET` | Xem tài khoản đang đăng nhập | Đăng nhập |
| `POST` với `action=login` | Đăng nhập và tạo phiên | CSRF |
| `POST` với `action=logout` | Đăng xuất | Đăng nhập và CSRF |

Lấy CSRF token trước request POST. Với đăng nhập, gửi:

```json
{
  "action": "login",
  "email": "nguyenvana@example.com",
  "password": "matkhau123"
}
```

Request đăng xuất:

```json
{
  "action": "logout"
}
```

Postman cần giữ cookie session từ response đăng nhập để gọi API riêng tư. Không ghi thông tin đăng nhập thật vào collection hoặc báo cáo.

### 5.9 Hồ sơ cá nhân

**URL:** `/api/profile.php`  
**Đăng nhập:** Có

- `GET`: trả họ tên, email, số điện thoại, ngày sinh và ngày tạo tài khoản.
- `POST`: cập nhật ngày sinh; cần CSRF.

```json
{
  "action": "update_birthday",
  "date_of_birth": "2000-01-01"
}
```

Gửi ngày sinh rỗng để xóa ngày sinh. Ngày ở tương lai hoặc ngày không hợp lệ bị từ chối.

### 5.10 Kiểm tra mã giảm giá

**Method:** `POST`  
**URL:** `/api/coupon.php`  
**Đăng nhập:** Không  
**CSRF:** Có

```json
{
  "code": "MA_VOUCHER",
  "subtotal": 250000
}
```

API dùng hàm tính voucher của website để kiểm tra mã, điều kiện tối thiểu và loại giảm giá. Response thành công trả loại voucher, số tiền giảm và tổng sau giảm. Mã không hợp lệ/không đủ điều kiện trả `422`. API này chỉ kiểm tra và tính mức giảm, không tự đặt đơn hàng.

### 5.11 Giỏ hàng

**URL:** `/api/cart.php`  
**Đăng nhập:** Có  
**Nguồn:** API đã có; được mở rộng để hỗ trợ đọc giỏ hàng bằng GET và nhận JSON body.

- `GET`: xem danh sách sản phẩm, số lượng và tổng tiền.
- `POST` action `add`: thêm sản phẩm.
- `POST` action `set`: đặt số lượng; quantity nhỏ hơn hoặc bằng 0 sẽ xóa sản phẩm.
- `POST` action `remove`: xóa một sản phẩm.
- `POST` action `clear`: xóa toàn bộ giỏ hàng.

Ví dụ thêm sản phẩm:

```http
POST /dacsanvinhlong/api/cart.php
Content-Type: application/json
```

```json
{
  "action": "add",
  "product_id": 1,
  "quantity": 2
}
```

API kiểm tra sản phẩm hoạt động và tồn kho; `404` nếu không tìm thấy sản phẩm, `409` nếu hết hàng. Dữ liệu giỏ của tài khoản được lưu đồng bộ theo cơ chế hiện tại.

### 5.12 Lịch sử đơn hàng

**Method:** `GET`  
**URL:** `/api/orders.php`  
**Đăng nhập:** Có

Chỉ trả đơn thuộc tài khoản hiện tại, tối đa 100 đơn mới nhất.

```http
GET /dacsanvinhlong/api/orders.php
```

### 5.13 Chi tiết đơn hàng

**Method:** `GET`  
**URL:** `/api/order.php?code={order_code}`  
**Đăng nhập:** Có

Trả thông tin giao hàng, phương thức thanh toán, các khoản tiền và danh sách sản phẩm. Chỉ chủ tài khoản của đơn hàng được xem.

```http
GET /dacsanvinhlong/api/order.php?code=VL20261212-ABC123
```

### 5.14 Theo dõi đơn hàng

**URL:** `/api/tracking.php`  
**Đăng nhập:** Có  
**Nguồn:** API đã có, giao diện theo dõi đơn đang sử dụng.

- `GET ?code={order_code}`: trả trạng thái, tiến độ, mốc giao hàng, tuyến đường và lịch sử của đơn thuộc tài khoản hiện tại.
- `POST`: lưu tuyến đường giao hàng của đơn. Body form gồm `code` và `route` (JSON string); cần CSRF field `csrf`. Tuyến đường phải có loại `road` hoặc `simulated`, 2–2000 điểm tọa độ hợp lệ và khớp vùng điểm đi/đến.

Vị trí giao hàng mô phỏng không đồng nghĩa với dữ liệu GPS trực tiếp.

## 6. Hướng dẫn kiểm thử bằng Postman

Collection: `api/postman-collection.json` hoặc tải bằng nút **Import Postman Collection** trên trang `/api/index.php`.

1. Mở Postman → **Import** → chọn file `api/postman-collection.json`.
2. Sửa collection variable `base_url` nếu địa chỉ website khác `http://localhost/dacsanvinhlong`.
3. Chạy **Lấy CSRF** trước các request đăng ký, đăng nhập, cập nhật hồ sơ, kiểm tra voucher và đăng xuất. Request này lưu CSRF token vào collection variable và tạo cookie session.
4. Để gọi API yêu cầu đăng nhập, điền tài khoản thử nghiệm của website vào **Đăng nhập API** rồi gửi request. Postman tự giữ cookie session cho các request tiếp theo.
5. Đổi `product_id` và `order_code` bằng dữ liệu thử nghiệm có thật. Chỉ gửi request thêm sản phẩm vào giỏ khi đã đăng nhập.
6. Có thể chạy các request GET công khai mà không cần đăng nhập.

Collection có 20 request, chia thành nhóm API công khai và nhóm tài khoản/giỏ hàng/đơn hàng.

## 7. Kiểm thử đã thực hiện

- PHP lint cho các file API mới và các file liên quan: không có lỗi cú pháp.
- Kiểm tra Postman Collection: JSON hợp lệ; các request trỏ đến route có trong source.
- Trên localhost, API tài liệu, collection, danh mục, danh sách/chi tiết sản phẩm và danh sách/chi tiết tin tức trả `200`.
- Tham số sai của API sản phẩm trả `400`; gọi sai method của API voucher trả `405`.
- API riêng tư khi chưa đăng nhập trả `401`.
- Test CSRF hợp lệ với đăng nhập sai thông tin trả `401` (không bị nhầm thành lỗi CSRF); body đăng ký sai dữ liệu trả `400`; mã voucher không tồn tại trả `422`.
- Không tạo tài khoản thử nghiệm hoặc đơn hàng mới trong quá trình kiểm thử.

Các API cần tài khoản hợp lệ (thao tác giỏ hàng, xem hồ sơ và đơn hàng) cần được kiểm thử đầy đủ bằng tài khoản test riêng trong Postman.

## 8. Phạm vi hiện tại và giới hạn

- Luồng **tạo đơn hàng** vẫn được xử lý bởi trang `checkout.php`. Chưa có `POST /api/orders.php`; việc này giữ nguyên quy trình kiểm tra tồn kho, voucher, thanh toán và transaction hiện hữu, tránh tạo một luồng đặt hàng thứ hai không đồng bộ.
- Các thao tác CRUD quản trị trong thư mục `admin/` chưa được chuyển thành API REST.
- API đăng ký/đăng nhập dựa trên phiên PHP và cookie session hiện tại, không dùng JWT.
- API đơn hàng/giỏ hàng/hồ sơ cần phiên đăng nhập; không đưa thông tin cá nhân hoặc mật khẩu thật vào tài liệu, Postman Collection hay ảnh chụp báo cáo.
- API theo dõi trả dữ liệu tuyến đường mô phỏng/đã lưu trong hệ thống; không phải dịch vụ định vị GPS trực tiếp.

## 9. Tài khoản người bán doanh nghiệp

### 9.1 Use case và luồng nghiệp vụ

**Tác nhân:** doanh nghiệp/người bán, quản trị viên và khách hàng.

1. Doanh nghiệp điền thông tin pháp lý, địa chỉ Vĩnh Long, logo, giấy phép kinh doanh và mật khẩu tại `seller/register.php`.
2. Máy chủ kiểm tra email/mã số thuế/số giấy phép không trùng, kiểm tra MIME và dung lượng tệp, mã hóa mật khẩu bằng `password_hash()`, rồi tạo hồ sơ `pending`.
3. Quản trị viên mở `admin/sellers.php`, lọc trạng thái, xem hồ sơ và giấy phép; sau đó duyệt, từ chối kèm lý do, khóa hoặc mở khóa doanh nghiệp.
4. Người bán đăng nhập tại `seller/login.php`. Trang trạng thái hiển thị rõ hồ sơ chờ duyệt, bị từ chối (kèm lý do) hoặc bị khóa. Chỉ hồ sơ `approved` mới vào được dashboard.
5. Người bán đã duyệt thêm/sửa/ẩn/lưu trữ sản phẩm, quản lý nhiều ảnh và cập nhật tồn kho. Mọi sản phẩm mới hoặc chỉnh sửa chờ admin duyệt trước khi hiển thị; biểu mẫu và trang chi tiết hiển thị công ty cung cấp từ hồ sơ doanh nghiệp. Mỗi biến động kho được ghi vào `stock_logs`; sản phẩm hết hàng tự ngừng bán.
6. Trang cửa hàng và checkout chỉ chấp nhận sản phẩm chưa xóa mềm, đang hiển thị và thuộc người bán đã duyệt. Checkout khóa tồn kho trong transaction, kiểm tra lại số lượng và ghi nhật ký giảm kho cùng đơn hàng.

### 9.2 Bảng và quan hệ

Schema nền tiếp tục dùng `users`, `categories`, `products`, `product_images`; migration thêm `sellers`, `stock_logs` và các cột `seller_id`, `unit`, `expiry_date`, `seller_visibility`, `deleted_at` vào `products`. Migration `database/product_review.sql` thêm `review_status` và lý do từ chối; sản phẩm cũ mặc định đã duyệt để không làm gián đoạn cửa hàng.

- `users` 1–1 `sellers`; `sellers.user_id` duy nhất và liên kết tài khoản có vai trò `seller`.
- `users` 1–n `sellers` qua `reviewed_by` để lưu quản trị viên duyệt hồ sơ.
- `sellers` 1–n `products`; sản phẩm cũ có `seller_id = NULL` để tương thích dữ liệu nền.
- `categories` 1–n `products`; `products` 1–n `product_images`.
- `products` 1–n `stock_logs`; mỗi nhật ký còn liên kết người sửa ở `users`. Sản phẩm có nhật ký kho không bị xóa cứng.
- `sellers.status`: `pending`, `approved`, `rejected`, `suspended`. Tồn kho và trạng thái hiển thị sản phẩm được quản lý riêng.

### 9.3 Cấu trúc phần người bán

| Thư mục/tệp | Trách nhiệm |
|---|---|
| `config/seller.php` | Địa phương hợp lệ, giới hạn file và MIME được phép |
| `models/Seller.php` | Đăng ký, đăng nhập, tra cứu và cập nhật hồ sơ |
| `models/SellerProduct.php` | CRUD, kiểm tra chủ sở hữu, tồn kho và lịch sử kho |
| `controllers/SellerAuthController.php` | Validate đăng ký/đăng nhập và quản lý session |
| `controllers/SellerProductController.php` | Dashboard và thao tác sản phẩm người bán |
| `controllers/AdminSellerController.php` | Duyệt/từ chối/khóa/mở khóa doanh nghiệp |
| `views/seller/`, `views/admin/sellers.php` | Giao diện người bán và quản trị |
| `seller/`, `admin/sellers.php` | Các route giao diện |
| `public/uploads/` | Tệp upload ngẫu nhiên tên; `.htaccess` chặn truy cập script |

Kết nối tiếp tục dùng `db()` trong `config/database.php` với PDO, `utf8mb4`, exception mode và prepared statements không mô phỏng. CSRF tái sử dụng `csrf_token()`/`verify_csrf()` trong `includes/functions.php`; kiểm tra quyền dùng `checkSeller()`/`checkAdmin()` trong `includes/seller_auth.php`.

### 9.4 Cài đặt trên XAMPP

1. Bật Apache và MySQL trong XAMPP; bật các extension PHP `pdo_mysql`, `fileinfo`, `mbstring`.
2. Nếu khởi tạo database mới, import `database/dac_san_vinh_long.sql` trước. **Tệp này có lệnh `DROP DATABASE`; không import lại vào database đang có dữ liệu cần giữ.**
3. Import `database/database.sql` đúng một lần để bổ sung schema người bán và dữ liệu mẫu, sau đó import `database/product_review.sql` đúng một lần để bật kiểm duyệt sản phẩm.
4. Với database đã chạy migration người bán, chỉ chạy `database/product_review.sql` một lần. Kiểm tra cấu hình local tại `config/database.local.php` và đặt quyền ghi cho `public/uploads/`.
5. Trong `php.ini`, bảo đảm `file_uploads=On`, `upload_max_filesize=5M` và `post_max_size` đủ lớn cho nhiều ảnh (ví dụ `64M`); khởi động lại Apache sau khi đổi cấu hình.
6. Truy cập `http://localhost/dacsanvinhlong/seller/register.php` để đăng ký, `.../seller/login.php` để đăng nhập và `.../admin/sellers.php` để quản trị hồ sơ.

Dữ liệu mẫu trong migration có ba người bán: `namroi@example.vn`, `tambinh@example.vn`, `dacsan@example.vn`; mật khẩu mẫu là `password` (chỉ dành cho local/đồ án). Hai hồ sơ đầu đã duyệt, hồ sơ thứ ba đang chờ duyệt. Đường dẫn giấy phép trong hồ sơ mẫu chỉ là dữ liệu minh họa; đăng ký thật sẽ lưu tệp do người dùng tải lên.

### 9.5 Kiểm tra đã thực hiện

- PHP lint cho controller, model, route và view mới.
- Kiểm tra PDO với MariaDB cục bộ; xác nhận schema và dữ liệu seed.
- Thử đăng nhập người bán đã duyệt/chờ duyệt, từ chối quyền truy cập sản phẩm với tài khoản chờ duyệt và kiểm tra guard/IDOR.
- Gửi đăng ký multipart qua HTTP để kiểm tra CSRF, tệp logo/giấy phép, MIME và lưu trạng thái `pending`; xóa tài khoản và tệp của lượt kiểm thử sau khi xác nhận.
- Chạy CRUD sản phẩm, cập nhật tồn kho, nhật ký, ẩn/hiện và xóa mềm trong kiểm thử rồi dọn dữ liệu kiểm thử.
- Kiểm tra sản phẩm chờ duyệt không xuất hiện công khai và trang admin có thao tác duyệt/từ chối.
- Smoke test trang cửa hàng và API danh sách/chi tiết sản phẩm sau khi bổ sung điều kiện duyệt người bán.
