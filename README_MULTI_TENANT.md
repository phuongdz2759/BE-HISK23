# Hệ Thống Multi-Tenant (One DB Per Tenant)

Dự án này đã được phát triển để hỗ trợ **Multi-Tenancy** với kiến trúc **One Database Per Tenant**. Mỗi tenant sẽ có một database riêng biệt, đảm bảo tính bảo mật và tách biệt dữ liệu hoàn toàn.

## 🏗️ Kiến Trúc

### Cấu trúc Multi-Tenant

```
┌─────────────────────────────────────┐
│   Main Database (mysql)             │
│   └── tenants table                 │
│       - Lưu thông tin các tenant    │
└─────────────────────────────────────┘
           │
           ├── Tenant 1 → Database: phongkham_abc
           ├── Tenant 2 → Database: phongkham_xyz
           └── Tenant 3 → Database: phongkham_def
```

### Các thành phần chính:

1. **Model Tenant** (`app/Models/Tenant.php`)

    - Quản lý thông tin các tenant
    - Tự động tạo và quản lý database connection

2. **TenantService** (`app/Services/TenantService.php`)

    - Service để quản lý tenant
    - Xác định tenant từ request (subdomain/header)
    - Tạo/xóa tenant và database

3. **Middleware DynamicDB** (`app/Http/Middleware/DynamicDB.php`)

    - Tự động xác định tenant từ request
    - Thiết lập connection động cho tenant

4. **Trait UsesTenantConnection** (`app/Traits/UsesTenantConnection.php`)
    - Tự động sử dụng tenant connection cho tất cả models

## 🚀 Cài Đặt và Sử Dụng

### 1. Chạy Migration cho Main Database

```bash
php artisan migrate
```

Migration này sẽ tạo bảng `tenants` trong database chính.

### 2. Tạo Tenant Mới

```bash
php artisan tenant:create "Phòng khám ABC" abc
```

**Các tham số:**

-   `name`: Tên tenant (ví dụ: "Phòng khám ABC")
-   `domain`: Domain hoặc subdomain (ví dụ: "abc")
-   `--database`: Tên database (mặc định: `phongkham_{domain}`)
-   `--host`: Database host (mặc định từ .env)
-   `--port`: Database port (mặc định từ .env)
-   `--username`: Database username (mặc định từ .env)
-   `--password`: Database password (mặc định từ .env)

**Ví dụ đầy đủ:**

```bash
php artisan tenant:create "Phòng khám ABC" abc --database=phongkham_abc
```

Command này sẽ:

-   ✅ Tạo record trong bảng `tenants`
-   ✅ Tạo database mới cho tenant
-   ✅ Chạy migrations cho database của tenant
-   ✅ Hỏi có muốn chạy seeders không

### 3. Quản Lý Tenants

#### Liệt kê tất cả tenants:

```bash
php artisan tenant:list
```

#### Chạy migrations cho tenant:

```bash
# Migrate cho 1 tenant cụ thể
php artisan tenant:migrate abc

# Migrate cho tất cả tenants
php artisan tenant:migrate

# Migrate fresh (drop và tạo lại)
php artisan tenant:migrate abc --fresh

# Migrate và seed
php artisan tenant:migrate abc --seed
```

#### Chạy seeders cho tenant:

```bash
# Seed cho 1 tenant cụ thể
php artisan tenant:seed abc

# Seed cho tất cả tenants
php artisan tenant:seed

# Seed với seeder class cụ thể
php artisan tenant:seed abc --class=AdminSeeder
```

#### Xóa tenant:

```bash
# Soft delete (mặc định)
php artisan tenant:delete abc

# Hard delete (xóa vĩnh viễn)
php artisan tenant:delete abc --force

# Xóa kèm database
php artisan tenant:delete abc --force --drop-db
```

## 🌐 Xác Định Tenant

Hệ thống tự động xác định tenant từ request theo thứ tự ưu tiên:

### 1. Subdomain (Ưu tiên cao nhất)

```
https://abc.phongkham.com/api/admin/login
→ Tenant: abc
```

### 2. Header X-Tenant-ID

```http
X-Tenant-ID: 1
```

### 3. Header X-Tenant-Domain

```http
X-Tenant-Domain: abc
```

### 4. Query Parameter (cho testing)

```
/api/admin/login?tenant_id=1
/api/admin/login?tenant_domain=abc
```

## 📝 Cấu Hình

### File `.env`

Đảm bảo các biến môi trường sau được cấu hình:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=phongkham_main
DB_USERNAME=root
DB_PASSWORD=
```

### File `config/database.php`

Connection `tenant` đã được thêm vào config. Connection này sẽ được cấu hình động bởi middleware.

## 🔧 Models

Tất cả models đã được cập nhật để sử dụng `UsesTenantConnection` trait:

-   ✅ Admin
-   ✅ BacSi
-   ✅ BenhNhan
-   ✅ PhongKham
-   ✅ ChuyenKhoa
-   ✅ ChucVu
-   ✅ PhieuDatLich
-   ✅ ChiTietDatLich
-   ✅ LichLamViec
-   ✅ PhanQuyen
-   ✅ ChucNang
-   ✅ BacSiChuyenNganh
-   ✅ Slide

**Lưu ý:** Model `Tenant` luôn sử dụng connection `mysql` (main database).

## 🔐 Bảo Mật

1. **Tách biệt dữ liệu hoàn toàn**: Mỗi tenant có database riêng
2. **Middleware tự động**: Tự động xác định tenant và thiết lập connection
3. **Cache tenant**: Tenant được cache để tăng hiệu suất
4. **Validation**: Kiểm tra tenant tồn tại và active trước khi cho phép truy cập

## 📊 Workflow

### Khi có request đến:

1. **Middleware DynamicDB** được gọi
2. **TenantService** xác định tenant từ request
3. Nếu tìm thấy tenant:
    - Thiết lập connection động
    - Lưu tenant vào request
4. Tất cả models tự động sử dụng tenant connection
5. Dữ liệu được truy vấn từ database của tenant đó

### Khi tạo tenant mới:

1. Tạo record trong bảng `tenants` (main DB)
2. Tạo database mới
3. Chạy migrations cho database mới
4. (Tùy chọn) Chạy seeders

## 🧪 Testing

### Test với Postman/Insomnia:

**Cách 1: Dùng Header**

```http
POST http://localhost:8000/api/admin/login
X-Tenant-Domain: abc
Content-Type: application/json

{
    "email": "admin@example.com",
    "password": "123456"
}
```

**Cách 2: Dùng Query Parameter**

```
POST http://localhost:8000/api/admin/login?tenant_domain=abc
```

**Cách 3: Dùng Subdomain** (cần cấu hình DNS/hosts)

```
POST http://abc.localhost:8000/api/admin/login
```

## ⚠️ Lưu Ý Quan Trọng

1. **Main Database**: Luôn dùng connection `mysql` cho bảng `tenants`
2. **Tenant Databases**: Tự động sử dụng connection `tenant` (được cấu hình động)
3. **Migrations**: Cần chạy migrations cho cả main DB và từng tenant DB
4. **Seeders**: Seeders cần được chạy riêng cho từng tenant
5. **Backup**: Cần backup cả main DB và tất cả tenant databases

## 🐛 Troubleshooting

### Lỗi: "Connection refused"

-   Kiểm tra MySQL đang chạy
-   Kiểm tra thông tin kết nối trong `.env`

### Lỗi: "Database not found"

-   Chạy `php artisan tenant:migrate {tenant}` để tạo database và tables

### Lỗi: "Tenant not found"

-   Kiểm tra tenant đã được tạo: `php artisan tenant:list`
-   Kiểm tra domain/header trong request

## 📚 Tài Liệu Tham Khảo

-   [Laravel Multi-Tenancy](https://laravel.com/docs/database#multiple-database-connections)
-   [Tenancy for Laravel](https://tenancyforlaravel.com/)

---

**Phát triển bởi:** AI Assistant  
**Ngày:** 2025-11-15

