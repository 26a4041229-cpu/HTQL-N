# Sumitech PRM v3 — Hướng Dẫn Cài Đặt

## 🚀 Cài Đặt Nhanh

### 1. Yêu Cầu Hệ Thống
- PHP >= 8.0
- MySQL >= 5.7 hoặc MariaDB >= 10.3
- Web server: Apache (XAMPP/WAMP) hoặc Nginx
- Extension PHP: `pdo`, `pdo_mysql`, `mbstring`

### 2. Copy Files
```bash
# Copy thư mục vào web root (htdocs hoặc www)
# VD: C:\xampp\htdocs\sumitech_v3\
```

### 3. Tạo Database
```sql
-- Mở phpMyAdmin hoặc MySQL CLI, chạy file:
-- sumitech_v3/config/sumitech_db.sql
-- File này tạo database, bảng và dữ liệu mẫu tự động
```

### 4. Cấu Hình Kết Nối
Sửa file `config/database.php`:
```php
return [
    'host'    => 'localhost',
    'dbname'  => 'sumitech_db',
    'user'    => 'root',    // ← sửa nếu cần
    'pass'    => '',        // ← sửa nếu cần
    'charset' => 'utf8mb4',
];
```

### 5. Cấu Hình BASE_URL
Sửa file `config/bootstrap.php`, dòng `define('BASE_URL', ...)`:
```php
// Nếu chạy tại http://localhost/sumitech_v3
define('BASE_URL', 'http://localhost/sumitech_v3');

// Nếu chạy tại http://localhost
define('BASE_URL', 'http://localhost');
```

### 6. Truy Cập
M�� trình duyệt: `http://localhost/sumitech_v3/`

---

## 🔑 Tài Khoản Demo

| Tên đăng nhập | Mật khẩu | Vai trò        |
|---------------|----------|----------------|
| `admin`       | `123456` | Quản trị viên  |
| `kinhdoanh`   | `123456` | Kinh doanh     |
| `kysu`        | `123456` | Kỹ sư          |
| `thucky`      | `123456` | Thư ký         |
| `muahang`     | `123456` | Mua hàng       |

---

## ✨ Tính Năng v3

- 🎨 **Giao diện xanh lá** — Màu sắc thương hiệu Sumitech (Safety · Master · Innovation)
- 🏢 **Logo SMI** — Hiển thị ở sidebar và trang đăng nhập
- 👁️ **Xem chi tiết** — Tất cả các trang danh sách đều có modal xem chi tiết
- 🔍 **Tìm kiếm thông minh** — Dropdown nhân viên (họ tên + mã NV + phòng ban)
- 🏗️ **Tìm kiếm chủ đầu tư** — Gõ để tìm, hoặc thêm mới ngay trong form
- 📊 **Báo cáo thống kê** — Biểu đồ và thống kê theo trạng thái, dự án, tháng
- 🔐 **Phân quyền mở rộng** — Nhân viên kinh doanh xem được Vật tư, NCC, Đơn hàng
- ✅ **Phê duyệt cải tiến** — Giao diện card với timeline trạng thái
- 🗃️ **Database đầy đủ** — Bảng NhaCungCap và DonHang được bổ sung
