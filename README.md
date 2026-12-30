# Website Đặc Sản Vĩnh Long

Đồ án chuyên ngành: **Xây dựng hệ thống hỗ trợ tìm kiếm và đặt mua đặc sản – trái cây trên địa bàn tỉnh Vĩnh Long**

**Website:** https://dacsanvinhlong.free.je

## Tác giả

| | |
|---|---|
| Sinh viên | Nguyễn Đại Phát |
| MSSV | 110123154 |
| Lớp | DA23TTD |
| Email | dfat0612@gmail.com |
| Điện thoại | 0397923776 |
| Giảng viên hướng dẫn | ThS. Võ Thành C |
| Đơn vị | Khoa Công nghệ thông tin, Trường Kỹ thuật và Công nghệ |

## Cấu trúc thư mục

| Thư mục | Nội dung |
|---|---|
| [`setup/`](setup) | Hướng dẫn cài đặt, sơ đồ triển khai và dữ liệu thử |
| [`scr/`](scr) | Mã nguồn website |
| [`progress-report/`](progress-report) | Báo cáo tiến độ |
| [`thesis/doc/`](thesis/doc) | Báo cáo đồ án dạng Word |
| [`thesis/pdf/`](thesis/pdf) | Báo cáo đồ án dạng PDF |
| [`thesis/html/`](thesis/html) | Tài liệu dạng web |
| [`thesis/abs/`](thesis/abs) | Slide, video trình bày |
| [`thesis/refs/`](thesis/refs) | Tài liệu tham khảo |
| [`soft/`](soft) | Phần mềm sử dụng |

## Chức năng

| Vai trò | Chức năng |
|---|---|
| Khách hàng | Đăng ký, đăng nhập, tìm kiếm và lọc sản phẩm, giỏ hàng, mã giảm giá, đặt hàng (COD hoặc chuyển khoản VietQR), xem hóa đơn, theo dõi đơn |
| Người bán | Đăng ký hồ sơ doanh nghiệp, đăng và sửa sản phẩm, cập nhật tồn kho |
| Quản trị viên | Thống kê, quản lý sản phẩm, danh mục, tài khoản, đơn hàng, hóa đơn, duyệt người bán và sản phẩm |

Hạn chế hiện tại: yêu thích và đánh giá sản phẩm chưa hoàn chỉnh; chuyển khoản được đối soát thủ công; vị trí giao hàng là mô phỏng, không phải GPS.

## Công nghệ

PHP 8, MySQL/MariaDB (PDO), HTML, CSS, JavaScript, Bootstrap 5, Leaflet. Website chạy trên hosting InfinityFree.

## Cài đặt và chạy thử

Xem [setup/README.md](setup/README.md).

## Mã nguồn trong `scr/`

| Thư mục | Nội dung |
|---|---|
| `*.php` | Các trang của cửa hàng |
| `admin/`, `seller/` | Khu quản trị và kênh người bán |
| `api/` | API trả JSON và Postman Collection; tài liệu ở [scr/docs/API.md](scr/docs/API.md) |
| `controllers/`, `models/`, `views/` | Phần xử lý của kênh người bán |
| `includes/` | Header, footer và hàm dùng chung |
| `config/` | Cấu hình; các file `*.example.php` là mẫu |
| `database/` | Các file SQL trong quá trình phát triển |
| `assets/`, `img/` | CSS, JavaScript và hình ảnh |
| `tools/` | Script xử lý ảnh và dữ liệu khi phát triển |
