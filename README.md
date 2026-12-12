# PTTKHDT-CNPM — Hệ thống Quản lý & Đặt vé Xem phim CGV Cinemas

Source code đồ án chung hai môn **Công nghệ phần mềm (CNPM)** và **Phân tích thiết kế hướng đối tượng (PTTKHĐT)**.

Thiết kế giao diện tham khảo: [Figma](https://www.figma.com/design/CkhP9SAfaqAsaRVtQMUqub/Final?node-id=1-2&m=dev)

## Cấu trúc repository

- [`cgv-web/`](./cgv-web/README.md) — Ứng dụng Web chuẩn **PHP Laravel 12 + Blade + Tailwind CSS v4**, tổ chức theo kiến trúc **3 lớp (`PL / BLL / DAL / DTO`)** gồm 21 màn hình, Migrations + Seeders (SQLite/MySQL) và kiểm thử PHPUnit.
- `diagrams/` — Sơ đồ Use Case & Wireframe Draw.io (`PTTK_CGV_29_sheet_Use_Case.drawio`, `PTTK_CGV_Wireframe_GiaoDien.drawio`).
- `code.js`, `manifest.json`, `Untitled.pdf` — Tài nguyên plugin/wireframe Figma.
- Nhánh `backup-react-prototype` — Lưu giữ nguyên bản prototype React/TypeScript ban đầu trước khi chuyển sang PHP Laravel.

## Chạy ứng dụng PHP Laravel ở local

Yêu cầu: **PHP 8.2+**, **Composer**, **Node.js 20+** và **npm**.

```bash
git clone https://github.com/hotai2006/PTTKHDT-CNPM.git
cd PTTKHDT-CNPM/cgv-web
copy .env.example .env
php artisan key:generate
composer install
npm install
npm run build
php artisan migrate:fresh --seed
php artisan serve
```

Mở trình duyệt tại `http://127.0.0.1:8000` (chi tiết chuyển MySQL XAMPP và tài khoản demo xem tại [`cgv-web/README.md`](./cgv-web/README.md)).
