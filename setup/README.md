# Hướng dẫn cài đặt

| Tập tin | Nội dung |
|---|---|
| `database/dacsanvinhlong_mau.sql` | Dữ liệu thử: 182 sản phẩm, 15 danh mục, tin tức và ba tài khoản mẫu; không có thông tin khách hàng thật |

## Sơ đồ triển khai

```mermaid
flowchart LR
    A[Trình duyệt] -->|HTTP hoặc HTTPS| B[Apache và PHP 8<br/>thư mục scr]
    B -->|PDO| C[(MySQL hoặc MariaDB<br/>dac_san_vinh_long)]
    A --> D[Bản đồ OpenStreetMap]
    A --> E[Ảnh mã VietQR]
    B -.->|tùy chọn| F[Twilio SMS]
```

Máy cá nhân dùng XAMPP. Bản chạy thật dùng hosting InfinityFree: https://dacsanvinhlong.free.je

## Cài trên XAMPP

Cần XAMPP có PHP 8 trở lên, bật `pdo_mysql`, `mbstring` và `fileinfo`.

1. Tải repository về máy:

   ```
   git clone https://github.com/NGUYENDAIPHAT/cn-da23ttd-nguyendaiphat-xdhthttkvdmdstctdbtvl-dp.git
   ```

2. Chép **nội dung bên trong** thư mục `scr` vào `C:\xampp\htdocs\dacsanvinhlong`.
3. Chép thư mục `scr\img` vào `C:\xampp\htdocs\img`, vì đường dẫn ảnh sản phẩm bắt đầu từ gốc máy chủ (`/img/...`).
4. Bật Apache và MySQL. Trong phpMyAdmin, tạo database mới tên `dac_san_vinh_long` (bảng mã `utf8mb4_unicode_ci`), rồi import `setup/database/dacsanvinhlong_mau.sql`. Các file SQL trong `scr/database` là lịch sử phát triển, không cần import.
5. Trong `C:\xampp\htdocs\dacsanvinhlong\config`, chép `database.local.example.php` thành `database.local.php` và `vietqr.example.php` thành `vietqr.php`, rồi sửa cho đúng với máy của bạn.
6. Mở http://localhost/dacsanvinhlong/

## Tài khoản mẫu

Chỉ có trong dữ liệu thử trên máy, mật khẩu đều là `password`.

| Vai trò | Email | Trang đăng nhập |
|---|---|---|
| Quản trị viên | `admin@example.vn` | `/login.php` |
| Khách hàng | `khachhang@example.vn` | `/login.php` |
| Người bán | `nguoiban@example.vn` | `/seller/login.php` |

## Gửi OTP qua SMS (tùy chọn)

Khôi phục mật khẩu cần các biến môi trường `TWILIO_ACCOUNT_SID`, `TWILIO_AUTH_TOKEN` và `TWILIO_FROM_NUMBER`.
