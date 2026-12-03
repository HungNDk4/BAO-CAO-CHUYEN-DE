# MAISON P&H — HỆ THỐNG THƯƠNG MẠI ĐIỆN TỬ NƯỚC HOA CHÍNH HÃNG

## 1. Thông tin đề tài & Nhóm thực hiện
- **Tên đề tài:** Nghiên cứu kiến trúc, quy trình phát triển và tối ưu hóa hệ quản trị cơ sở dữ liệu cho hệ thống thương mại điện tử **Maison P&H** (nền tảng Bagisto 2.4.x / Laravel 12).
- **Nhánh phát triển chính:** `feature/vietnamese-localization`
- **Thành viên nhóm (02 thành viên):**
  1. **Nguyễn Duy Hùng** (Leader / Tech Lead) — Kiến trúc Bagisto, hạ tầng Laragon Apache, tối ưu CSDL MySQL, tích hợp Google OAuth 2.0 & Cổng thanh toán SePay, chủ biên Báo cáo Chuyên đề 1.
  2. **Phát** (QA / Content & Visual) — Quản trị Jira Kanban, nhận diện thương hiệu & hình ảnh **Maison P&H**, kiểm thử hộp đen chuẩn ISTQB & đánh giá ISO/IEC 25010, chủ biên Báo cáo Chuyên đề 2.

---

## 2. Tuyên bố liêm chính học thuật (Academic Integrity)
- **Kế thừa mã nguồn mở:** Hệ thống được phát triển dựa trên nền tảng mã nguồn mở **Bagisto 2.4.x** (Webkul Software Pvt. Ltd., giấy phép MIT) phục vụ mục đích nghiên cứu, thực nghiệm và bảo vệ Chuyên đề tốt nghiệp.
- **Dữ liệu & hình ảnh:** Toàn bộ sản phẩm, hình ảnh, banner và thông tin giao dịch thử nghiệm chỉ phục vụ mục đích học thuật phi thương mại.
- **Tài khoản mẫu cục bộ:** Tài khoản quản trị demo (`admin@example.com` / `admin123`) chỉ dùng trong môi trường phát triển cục bộ.

---

## 3. Công nghệ & Quy mô dữ liệu
- **Backend:** PHP 8.3, Laravel 12.x, Bagisto 2.4.x
- **Frontend:** Blade Templates, Vue 3, Tailwind CSS 3, Vite 6 (Font tiếng Việt `Be Vietnam Pro` & `Playfair Display`)
- **Database:** MySQL 8.4 (InnoDB, EAV Architecture, UTF8MB4)
- **Môi trường vận hành:** Laragon Apache (`http://bagisto-store.com`), `ngrok` (test IPN/Webhook từ Internet)
- **Quy mô dữ liệu thực nghiệm:**
  - **143 sản phẩm** nước hoa trong `products` (**32 sản phẩm** đã đồng bộ đầy đủ hình ảnh từ `picturetemplate/`)
  - **50 đơn hàng** rải đều từ `28/09/2026` đến `28/11/2026` (đầy đủ 7 trạng thái)
  - **12 khách hàng**

---

## 4. Các tính năng & Thực nghiệm nổi bật
1. **Bản địa hóa & Nhận diện thương hiệu Maison P&H:**
   - Song ngữ Việt – Anh (`vi` / `en`), tiền tệ `VNĐ (₫)`, Việt hóa toàn diện Storefront & Admin.
   - Mở rộng EAV (*Dung tích, Nhóm hương, Nồng độ*), **Kim tự tháp 3 tầng hương**, **Scent Finder Quiz** (`/tim-mui-huong`).
2. **Đăng nhập Google OAuth 2.0 (`SocialLogin`):**
   - Hỗ trợ `stateless()` callback, đồng bộ cấu hình giữa `.env` và `core_config`.
3. **Cổng thanh toán SePay (Sandbox VietQR & IPN `ORDER_PAID`):**
   - Ký HMAC-SHA256 Base64 chuẩn SDK `sepayvn/sepay-pg-php`, truyền `payment_method=BANK_TRANSFER` chuyển thẳng sang màn hình QR VietQR (`choose_payment_method=0`).
   - Xử lý webhook/IPN bảo mật (`Authorization: Apikey` / `X-Secret-Key`), khóa bi quan `DB::transaction()` + `lockForUpdate()`, tự động hủy đơn (`canceled`) khi `cancel_url`, tự động xuất hóa đơn (`processing`) khi `success_url` / IPN.
4. **Tra cứu đơn hàng & Quản trị 7 trạng thái đơn hàng:**
   - Trang **Tra cứu đơn hàng** (`/order-tracking`) gắn ở Footer, giới hạn tần suất `throttle:5,1`, ẩn thông tin nhạy cảm (PII).
   - Admin bổ sung thanh lọc nhanh 7 trạng thái (`pending_payment`, `pending`, `processing`, `completed`, `canceled`, `closed`, `fraud`) và dropdown cập nhật trạng thái trực tiếp trong chi tiết đơn.
5. **3 Thực nghiệm tối ưu CSDL MySQL (`tools/bench_*.php`):**
   - `bench_search_vietnamese.php`: So sánh `LIKE %...%` vs `B-Tree` vs `FULLTEXT (ngram)` bằng `EXPLAIN ANALYZE` (`10k / 100k / 500k` dòng).
   - `bench_concurrency_inventory.php`: Mô phỏng tranh chấp tồn kho có/không `SELECT ... FOR UPDATE`.
   - `bench_backup_checksum.php`: Sao lưu `mysqldump --single-transaction` và đối chiếu `COUNT(*)` + `CHECKSUM TABLE`.

---

## 5. Hướng dẫn cài đặt & Vận hành (Laragon Windows)

> **Yêu cầu:** Laragon (Apache, PHP >= 8.3, MySQL >= 8.0, Composer). Bật extension: `pdo_mysql`, `fileinfo`, `intl`, `gd`, `zip`, `curl` (và khuyến nghị bật `opcache.enable=1` trong `php.ini` để tăng tốc độ).

### Bước 1: Clone & Cài đặt thư viện
```bash
git clone https://github.com/HungNDk4/BAO-CAO-CHUYEN-DE.git
cd BAO-CAO-CHUYEN-DE
composer install
```

### Bước 2: Nạp Cơ sở dữ liệu
```bash
mysql -u root -e "CREATE DATABASE IF NOT EXISTS bagisto_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -u root bagisto_db < mockdata/database_final.sql
```

### Bước 3: Cấu hình `.env` & Liên kết thư mục ảnh
1. Copy `.env.example` thành `.env`, cấu hình `DB_DATABASE=bagisto_db`, `APP_URL=http://bagisto-store.com`, cùng các khóa `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, `SEPAY_MERCHANT_ID`, `SEPAY_SECRET_KEY`.
2. Tạo key và liên kết `public/storage` $\rightarrow$ `storage/app/public`:
   ```bash
   php artisan key:generate
   php artisan storage:link
   ```
3. (Nếu có cập nhật ảnh mới trong `picturetemplate/`):
   ```bash
   php tools/import_perfume_images.php
   ```

### Bước 4: Cấu hình Virtual Host Laragon & Tối ưu tốc độ
1. Trong Laragon **Cấu hình chung**: đặt **Định dạng host ảo** là `{name}.com` (hoặc tạo junction `mklink /J D:\tool\laragon\www\bagisto-store D:\CD12\bagisto-store`) rồi **Tải lại Apache**.
2. Chạy cache cấu hình, route và view:
   ```bash
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   ```

---

## 6. Truy cập hệ thống & Kiểm thử

- **Storefront:** [http://bagisto-store.com](http://bagisto-store.com)
- **Tra cứu đơn hàng:** [http://bagisto-store.com/order-tracking](http://bagisto-store.com/order-tracking)
- **Admin Panel:** [http://bagisto-store.com/admin](http://bagisto-store.com/admin) (`admin@example.com` / `admin123`)

### Chạy kiểm thử tự động (Pest & Pint)
```bash
php artisan optimize:clear
php artisan test packages/Webkul/Shop/tests/Feature/SepayWebhookTest.php
./vendor/bin/pint --test
```
*(Sau khi chạy test xong, chạy lại `php artisan config:cache; php artisan route:cache; php artisan view:cache` nếu tiếp tục demo trên Laragon).*
