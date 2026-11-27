# Ứng dụng Web quản lý và chia sẻ địa điểm tiện ích cộng đồng

Đồ án cá nhân xây dựng bằng **PHP 8.4, Laravel 13.x, Blade, Bootstrap 5.3.x, JavaScript, Leaflet 1.9.4, OpenStreetMap và MySQL 8.4**. Ứng dụng hỗ trợ khách tra cứu địa điểm, người dùng gửi đề xuất kèm ảnh và quản trị viên kiểm duyệt trước khi công khai.

## 1. Thành phần chính

- Khách: xem danh sách/bản đồ, tìm theo tên/địa chỉ, lọc loại tiện ích, xem chi tiết và ảnh công khai.
- Người dùng: đăng ký, đăng nhập, gửi đề xuất, tải ảnh, theo dõi trạng thái và lý do từ chối.
- Quản trị viên: quản lý danh mục, địa điểm, tài khoản, hàng đợi kiểm duyệt; duyệt/từ chối đề xuất.
- CSDL nghiệp vụ: `nguoi_dung`, `loai_tien_ich`, `dia_diem`, `anh_dia_diem`, `nhat_ky_duyet`.

CSDL đang dùng là `ban_do_tien_ich`. Ngày 16/11/2026 chỉ đổi tên CSDL và bảng; tên cột, dữ liệu có dấu, ID, mật khẩu băm và đường dẫn ảnh được giữ nguyên. Bảng kỹ thuật dùng tên `phien_dang_nhap`, `ma_dat_lai_mat_khau`, `bo_nho_dem`, `khoa_bo_nho_dem`, `cong_viec`, `lo_cong_viec`, `cong_viec_loi`, `lich_su_cap_nhat`. Chỉ mục UNIQUE `(place_id, sort_order)` của ảnh đồng thời phục vụ tra cứu/sắp xếp; đã bỏ chỉ mục thường trùng hai cột này.

## 2. Chạy bằng Docker

Yêu cầu trên Windows: Docker Desktop + WSL2, Git, Node.js/npm.

Tại thư mục chứa `compose.yaml`:

```powershell
docker compose up -d --build
```

Ứng dụng: `http://127.0.0.1:8080`.

Trên máy phát triển ngày 12/11/2026, `localhost:8080` trả về Apache của XAMPP, còn `127.0.0.1:8080` trả về ứng dụng Docker. Khi demo hãy dùng địa chỉ IPv4 trên; xem kết quả kiểm tra trong `docs/Tien_do_tuan3_20261112.md` ở thư mục gốc dự án.

phpMyAdmin (tùy chọn):

```powershell
docker compose --profile tools up -d phpmyadmin
```

Sau đó mở `http://127.0.0.1:8081`.

## 3. Cấu hình Laravel lần đầu

Trong thư mục `src`, tạo `.env` từ `.env.example`. Không commit `.env` lên Git.

```powershell
Copy-Item .\src\.env.example .\src\.env

docker compose exec web php artisan key:generate
docker compose exec web php artisan migrate
docker compose exec web php artisan db:seed
```

Seeder mặc định chỉ tạo các danh mục tiện ích và có thể chạy lại. Tạo admin bằng lệnh:

```powershell
docker compose exec web php artisan app:create-admin
```

## 4. Build giao diện

```powershell
Set-Location .\src
npm.cmd install
npm.cmd run build
Set-Location ..
```

## 5. Kiểm tra CSDL

Sau khi migrations chạy xong:

```powershell
docker compose exec web php artisan migrate:status
docker compose exec web php artisan app:audit-database --require-mysql --check-files
```

Lệnh audit chỉ đọc. Nếu có `FAIL`, không dùng `migrate:fresh`; kiểm tra dữ liệu và migration liên quan trước.

## 6. Kiểm thử

Các bộ kiểm thử được tách để tránh vô tình sử dụng MySQL thật; chúng dùng SQLite trong bộ nhớ.

```powershell
docker compose exec web php vendor/bin/phpunit -c phpunit.auth.xml
docker compose exec web php vendor/bin/phpunit -c phpunit.places.xml
docker compose exec web php vendor/bin/phpunit -c phpunit.admin.xml
docker compose exec web php vendor/bin/phpunit -c phpunit.proposals.xml
docker compose exec web php vendor/bin/phpunit -c phpunit.accounts.xml
```

Không ghi “Đạt” trong báo cáo nếu chưa chạy thực tế trên phiên bản mã nguồn đang bàn giao.

## 7. Nguyên tắc dữ liệu công khai

Backend chỉ cho khách đọc địa điểm khi đồng thời:

- `status = approved`;
- `is_public = true`;
- chưa bị xóa mềm;
- danh mục đang hoạt động.

Ảnh đề xuất được lưu ở vùng riêng tư và trả qua controller có kiểm tra quyền.

## 8. Tài liệu

Xem thư mục `docs/` để đọc ERD, từ điển dữ liệu và thiết kế tổng thể. Dữ liệu `[MINH HỌA]` chỉ dùng để kiểm thử; khi bàn giao cần thay/bổ sung bằng dữ liệu khảo sát đã xác minh.
