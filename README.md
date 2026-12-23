# PTTKHDT-CNPM — Hệ thống Quản lý & Đặt vé Xem phim CGV Cinemas

Source code đồ án chung hai môn **Công nghệ phần mềm (CNPM)** và **Phân tích thiết kế hướng đối tượng (PTTKHĐT)**.

Thiết kế giao diện tham khảo: [Figma](https://www.figma.com/design/CkhP9SAfaqAsaRVtQMUqub/Final?node-id=1-2&m=dev)

## Cấu trúc repository

- [`cgv-web/`](./cgv-web/README.md) — Ứng dụng Web chuẩn **PHP Laravel 12 + Blade + Tailwind CSS v4**, tổ chức theo kiến trúc **3 lớp (`PL / BLL / DAL / DTO`)** gồm 21 màn hình, Migrations + Seeders (SQLite/MySQL) và kiểm thử PHPUnit (`78` tests).
- `diagrams/` — Sơ đồ Use Case & Wireframe Draw.io (`PTTK_CGV_29_sheet_Use_Case.drawio`, `PTTK_CGV_Wireframe_GiaoDien.drawio`).
- `run-cgv-web.bat` — Script khởi chạy tự động ứng dụng Web trên Windows (SQLite).
- `code.js`, `manifest.json`, `Untitled.pdf` — Tài nguyên plugin/wireframe Figma.
- Nhánh `backup-react-prototype` — Lưu giữ nguyên bản prototype React/TypeScript ban đầu trước khi chuyển sang PHP Laravel.

---

## Yêu cầu môi trường

| Thành phần | Phiên bản yêu cầu | Ghi chú / Extension cần thiết |
|---|---|---|
| **PHP** | `>= 8.2` (đã kiểm thử `8.2.12`) | Bật `pdo_mysql`, `mysqli`, `pdo_sqlite`, `mbstring`, `openssl`, `gd` trong `php.ini`. |
| **Composer** | `>= 2.x` | Dùng để cài các gói PHP trong `composer.json` (Laravel 12, `bacon/bacon-qr-code`). |
| **Node.js & npm** | Node.js `>= 20`, npm `>= 10` | Dùng để biên dịch Tailwind CSS v4 & Vite (`npm run build`). |
| **MySQL 8 / XAMPP** | MySQL `8.x` hoặc MariaDB (XAMPP) | Dùng khi chạy với MySQL; không bắt buộc nếu chạy nhanh bằng SQLite. |

---

## Hướng dẫn cài đặt và chạy code ở local

### Cách 1: Chạy nhanh trên Windows với `run-cgv-web.bat` (SQLite)

1. Clone repository về máy:
   ```bash
   git clone https://github.com/hotai2006/PTTKHDT-CNPM.git
   cd PTTKHDT-CNPM
   ```
2. Nhấp đúp tệp **`run-cgv-web.bat`** (hoặc chạy từ CMD). Script sẽ tự tạo `.env` từ `.env.example`, chạy `composer install`, sinh `APP_KEY`, chạy `npm install && npm run build`, tạo `database/database.sqlite`, chạy `php artisan migrate:fresh --seed` và tự mở trình duyệt tại **`http://127.0.0.1:8000`**.

---

### Cách 2: Cài đặt thủ công với SQLite

```bash
git clone https://github.com/hotai2006/PTTKHDT-CNPM.git
cd PTTKHDT-CNPM/cgv-web
```

- **Windows (CMD / PowerShell):**
  ```powershell
  copy .env.example .env
  composer install
  php artisan key:generate
  npm install
  npm run build
  type nul > database\database.sqlite   # Hoặc New-Item database\database.sqlite -ItemType File (PowerShell)
  php artisan migrate:fresh --seed
  php artisan serve
  ```
- **macOS / Linux:**
  ```bash
  cp .env.example .env
  composer install
  php artisan key:generate
  npm install
  npm run build
  touch database/database.sqlite
  php artisan migrate:fresh --seed
  php artisan serve
  ```

Mở trình duyệt tại: **`http://127.0.0.1:8000`**

---

### Cách 3: Chạy với MySQL (XAMPP / phpMyAdmin hoặc file `cgv_cinemas.sql`)

1. Khởi động **Apache** & **MySQL** trong XAMPP.
2. Tạo database **`cgv_cinemas`** (`utf8mb4_unicode_ci`) trong `http://localhost/phpmyadmin` — hoặc nạp trực tiếp file script `cgv_cinemas.sql` (nếu có kèm theo hồ sơ nộp bài):
   - Qua **phpMyAdmin**: tab **Import** → chọn `cgv_cinemas.sql` → nhấn **Go**.
   - Qua **CMD**: `mysql -u root < cgv_cinemas.sql`
   - Qua **PowerShell**: `Get-Content cgv_cinemas.sql -Raw | mysql -u root`
3. Trong `cgv-web/.env`, comment dòng `DB_CONNECTION=sqlite` và mở cụm MySQL:
   ```env
   # DB_CONNECTION=sqlite
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=cgv_cinemas
   DB_USERNAME=root
   DB_PASSWORD=
   ```
4. Nếu bạn tạo database trống (chưa import `.sql`), chạy thêm migration & dữ liệu mẫu:
   ```bash
   cd cgv-web
   php artisan migrate:fresh --seed
   ```
5. Xóa cache cấu hình và chạy server:
   ```bash
   php artisan config:clear
   php artisan serve
   ```

---

## Cấu hình tùy chọn (Email OTP & Cổng thanh toán)

- **Email OTP (Đăng ký / Đổi email / Quên mật khẩu):** Mặc định `.env.example` dùng `MAIL_MAILER=log`, toàn bộ mã OTP sẽ được ghi vào `cgv-web/storage/logs/laravel.log` để kiểm thử offline không cần SMTP thật. Nếu cấu hình SMTP Gmail, lưu ý đặt mật khẩu ứng dụng có khoảng trắng trong ngoặc kép:
  ```env
  MAIL_PASSWORD="abcd efgh ijkl mnop"
  ```
- **Cổng thanh toán:** Hệ thống tích hợp sẵn cổng thanh toán giả lập nội bộ (`/payment/gateway/{maDon}`) để thử nghiệm Thành công, Thất bại, Chờ đối soát và Hoàn vé. Nếu test VietQR **payOS** thật, điền thêm `PAYOS_CLIENT_ID`, `PAYOS_API_KEY`, `PAYOS_CHECKSUM_KEY` (và cụm `PAYOS_PAYOUT_*` nếu bật hoàn tiền tự động) trong `.env`.

---

## Tài khoản demo kiểm thử

Tất cả tài khoản mẫu sử dụng chung mật khẩu: **`cgv2026demo`** (đăng nhập tại `http://127.0.0.1:8000/auth/login` bằng **Email**; khách hàng có thể dùng cả SĐT).

| Mã | Email / SĐT đăng nhập | Mật khẩu | Vai trò / Hạng thẻ | Quyền & Trang chính |
|---|---|---|---|---|
| `KH01` | `minhanh@gmail.com` / `0909123456` | `cgv2026demo` | Khách hàng (**Gold Member**, 1.450đ) | Đặt vé (`/`), xem vé (`/tickets`), ưu đãi (`/promotions`) |
| `KH02` | `quocbao@gmail.com` / `0912888999` | `cgv2026demo` | Khách hàng (**VIP**, 3.820đ) | Quyền khách hàng + voucher đặc quyền VIP (`CGV-VIP-80K`) |
| `KH03` | `thuthao@gmail.com` / `0987654321` | `cgv2026demo` | Khách hàng (**Member**, 240đ) | Đặt vé, tích điểm, kiểm tra điều kiện hạng voucher |
| `NV01` | `nv01@cgv.vn` | `cgv2026demo` | Nhân viên bán vé (POS) | Quầy POS (`/ops/pos`), Bắp nước (`/ops/concessions`), Hoàn vé (`/ops/refund`), Giao ca (`/ops/shift`) |
| `NV02` | `nv02@cgv.vn` | `cgv2026demo` | Nhân viên soát vé | Soát vé QR (`/ops/checkin`) & xét nhãn tuổi `T13/T16/T18` |
| `NV03` | `nv03@cgv.vn` | `cgv2026demo` | Kế toán rạp | Vận hành quầy (`/ops/*`) & Báo cáo đối soát (`/admin/reports`) |
| `QL01` | `ql01@cgv.vn` | `cgv2026demo` | Quản lý rạp (Admin) | Toàn quyền Quản trị (`/admin/movies`, `/admin/rooms`, `/admin/pricing`, `/admin/people`, `/admin/settings`, `/admin/reports`) |

---

## Kiểm thử tự động & Xử lý lỗi thường gặp

- **Chạy kiểm thử PHPUnit** (dùng SQLite `:memory:` theo `phpunit.xml`, không ảnh hưởng CSDL chính):
  ```bash
  cd cgv-web
  php artisan test
  ```
- **Lỗi `Encountered unexpected whitespace` khi đọc `.env`:** Bọc giá trị có dấu cách (như `MAIL_PASSWORD`) bằng dấu ngoặc kép `"..."` rồi chạy `php artisan config:clear`.
- **Lỗi `Vite manifest not found`:** Chạy `npm install && npm run build` trong thư mục `cgv-web`.
- **Lỗi `could not find driver` (MySQL/SQLite):** Bỏ dấu `;` trước `extension=pdo_mysql`, `extension=mysqli`, `extension=pdo_sqlite`, `extension=gd` trong `php.ini`.
- **Cổng `8000` đã được sử dụng:** Chạy `php artisan serve --port=8080` và mở `http://127.0.0.1:8080` (có thể cập nhật thêm `APP_URL=http://127.0.0.1:8080` trong `.env` nếu cần test link đặt lại mật khẩu từ CLI).
