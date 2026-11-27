# Tiến độ thực hiện sớm nội dung tuần 3

Sinh viên: Trần Quốc Khánh — MSSV 110123116.

Đề tài: Xây dựng ứng dụng web quản lý và chia sẻ địa điểm tiện ích cộng đồng.

Ngày đối chiếu: 12/11/2026. Đây là bản tổng hợp để cập nhật báo cáo tiến độ, đối chiếu báo cáo tuần 2 và mã nguồn trên máy phát triển. Mốc nội dung tuần 3 trong kế hoạch là 30/11–06/12/2026; kết quả dưới đây được thực hiện sớm.

Các chức năng chính của tuần 3 đã được triển khai. Năm bộ kiểm thử tự động đạt 162 tests và 940 assertions; audit MySQL đạt 78 mục, không lỗi và không bỏ qua. Cần bổ sung nghiệm thu giao diện bằng trình duyệt, ảnh minh chứng và dữ liệu khảo sát trước khi khẳng định đã hoàn thiện toàn bộ ứng dụng.

## Công việc và kết quả thực hiện

| Công việc theo kế hoạch tuần 3 | Kết quả đối chiếu |
|---|---|
| Xây dựng giao diện web và tích hợp Leaflet/OpenStreetMap | Đã có mã giao diện tra cứu, danh sách, marker và tương tác chọn địa điểm; build Vite thành công. Chưa nghiệm thu trực quan lần này. |
| Hiển thị danh sách, vị trí, thông tin chi tiết | Đã có giao diện và API đọc dữ liệu MySQL; HTTP danh sách trả 7 địa điểm công khai. |
| Tìm kiếm, lọc theo loại tiện ích | Đã triển khai tìm tên/địa chỉ, lọc loại và phân trang; bộ test tra cứu đạt. |
| Người dùng đề xuất địa điểm | Đã triển khai chọn vị trí, nhập thông tin và gửi tối đa 3 ảnh JPEG/PNG/WebP, mỗi ảnh tối đa 2 MB. |
| Theo dõi trạng thái đề xuất | Đã có danh sách và chi tiết đề xuất của chính người gửi, trạng thái và lý do từ chối. |
| Admin duyệt hoặc từ chối | Đã có hàng đợi, xem ảnh/vị trí, quyết định duyệt hoặc từ chối có lý do, ghi lịch sử. |
| Chỉ công khai địa điểm hợp lệ | API yêu cầu đã duyệt, bật công khai, chưa xóa mềm và danh mục hoạt động; có test quyền đọc địa điểm và ảnh. |
| Chức năng bổ sung từ tuần 2 | Có khóa/mở tài khoản, thu hồi phiên cũ; bộ test tài khoản và audit đạt. |

## Kết quả kiểm chứng ngày 12/11/2026

Các lệnh chạy từ thư mục gốc dự án. PHPUnit chạy trong container web, PHP 8.4.27, PHPUnit 12.5.38. Năm cấu hình test dùng SQLite trong bộ nhớ, với chốt chặn tránh làm mới MySQL thật. Kết quả này kiểm chứng backend qua Laravel, không thay cho kiểm thử JavaScript hoặc nghiệm thu thao tác trên trình duyệt.

| Bộ kiểm thử | Tests | Assertions | Kết quả |
|---|---:|---:|---|
| `phpunit.auth.xml` | 30 | 133 | Đạt |
| `phpunit.places.xml` | 20 | 97 | Đạt |
| `phpunit.admin.xml` | 30 | 190 | Đạt |
| `phpunit.proposals.xml` | 41 | 310 | Đạt |
| `phpunit.accounts.xml` | 41 | 210 | Đạt |
| Tổng cộng | 162 | 940 | Không có test lỗi |

Lệnh chạy cho từng bộ:

```powershell
docker compose exec -T web php vendor/bin/phpunit -c phpunit.auth.xml --colors=never
docker compose exec -T web php vendor/bin/phpunit -c phpunit.places.xml --colors=never
docker compose exec -T web php vendor/bin/phpunit -c phpunit.admin.xml --colors=never
docker compose exec -T web php vendor/bin/phpunit -c phpunit.proposals.xml --colors=never
docker compose exec -T web php vendor/bin/phpunit -c phpunit.accounts.xml --colors=never
```

Kết quả môi trường và CSDL:

- `docker compose ps`: web và db đang chạy, db healthy.
- `docker compose exec -T web php artisan migrate:status`: cả 9 migration đã chạy, gồm auth_version và migration chốt ngày 11/11. Không cần chạy lại migration hoặc tạo lại CSDL.
- `docker compose exec -T web php artisan app:audit-database --require-mysql --check-files --json`: `ok=true`, driver MySQL, PASS 78, FAIL 0, SKIP 0. Đã đọc metadata khóa ngoại, index, CHECK được ENFORCED và đối chiếu tệp ảnh được tham chiếu. Không phải thử nghiệm tranh chấp đồng thời trên MySQL.
- `docker compose exec -T web php artisan app:check-public-places --json`: 7 điểm chưa xóa, 7 điểm công khai, 0 chờ duyệt, 0 đã duyệt nhưng ẩn, 1 trong thùng rác và 10 danh mục hoạt động.
- `npm.cmd run build` trong `src`: thành công, Vite 8.3.4, 69 modules.
- HTTP `http://127.0.0.1:8080`: 200, ứng dụng Laravel trên Apache Debian; API địa điểm và danh mục đều 200, lần lượt có 7 địa điểm và 10 danh mục, khớp số đếm CSDL.

Kết quả kiểm tra HTTP chi tiết được lưu tại [Ket_qua_HTTP_20261112.json](Ket_qua_HTTP_20261112.json). Các kết quả phản ánh dữ liệu tại thời điểm chạy, có thể thay đổi khi nhập thêm dữ liệu.

## Các vấn đề đã xử lý trong lần rà soát

1. Đồng bộ tên bảng lịch sử trong ERD tổng thể từ `PLACE_REVIEWS` sang `MODERATION_LOGS`.
2. Sửa liên kết tài liệu CSDL trong thiết kế tổng thể sang bản ngày 11/11.
3. Sửa mô tả migration thành đổi `place_reviews` sang `moderation_logs`.
4. Sửa hướng dẫn truy cập ứng dụng thành `http://127.0.0.1:8080`. Trên máy này, `localhost:8080` trả Apache Windows/XAMPP, API địa điểm trả 404; IPv4 127.0.0.1 trả đúng Docker. Đây là khác biệt điểm truy cập đã quan sát, chưa kết luận nguyên nhân phân giải hoặc cổng. Không thay đổi cấu hình XAMPP.

Lần làm việc này chạy kiểm thử, build và chỉnh tài liệu; không sửa logic ứng dụng, không tạo lại CSDL, không thêm dữ liệu khảo sát hoặc tài khoản vào MySQL.

## Phần chưa nghiệm thu và kế hoạch tiếp theo

1. Chạy kịch bản giao diện ba vai trò theo [Kich_ban_demo_tuan3_20261112.md](Kich_ban_demo_tuan3_20261112.md), ghi kết quả và chụp ảnh. Công cụ điều khiển trình duyệt đã dừng do không xác định chắc chắn URL hiện tại trên Windows; chưa hoàn thành bước xem giao diện trực tiếp và chưa tạo ảnh minh chứng.
2. Tạo các đề xuất thử nghiệm bằng tài khoản demo để trình diễn chờ duyệt, duyệt công khai và từ chối. MySQL hiện không có đề xuất chờ duyệt; việc test SQLite đạt không tự bổ sung dữ liệu demo vào MySQL.
3. Rà chất lượng dữ liệu trước demo: API có một điểm tên “Trạm xăng thử nghiệm 01” đang thiếu địa chỉ và thiếu nhãn `[MINH HỌA]`. Cần xác minh hoặc bổ sung nhãn/thông tin qua quản trị; không coi đây là dữ liệu khảo sát. Audit cấu trúc đạt không chứng minh tên, địa chỉ và vị trí là dữ liệu thực.
4. Bổ sung dữ liệu khảo sát đã xác minh và ảnh được phép sử dụng. Các bản ghi mô phỏng phải ghi rõ minh họa.
5. Xác minh nguồn ranh giới Hòa Thuận và phạm vi với giảng viên trước khi phát triển chọn vùng/khoanh vùng. Phần này chưa có trong mã nguồn và không được ghi là đã hoàn thành.
6. Hoàn thiện báo cáo, hướng dẫn sử dụng và kiểm tra bố cục trên điện thoại. Chưa ưu tiên đánh giá, bình luận hoặc tìm đường.

## Nội dung có thể đưa vào báo cáo gửi giảng viên

**Công việc theo kế hoạch:** Xây dựng giao diện web tích hợp bản đồ Leaflet/OpenStreetMap; hiển thị danh sách, vị trí và chi tiết địa điểm; tìm kiếm, lọc; triển khai đề xuất, theo dõi trạng thái và kiểm duyệt địa điểm.

**Kết quả thực hiện:** Em đã triển khai các chức năng chính của tuần 3 trước thời hạn, gồm tra cứu địa điểm trên danh sách/bản đồ, tìm kiếm/lọc, gửi đề xuất kèm ảnh, theo dõi trạng thái và duyệt/từ chối có lưu lịch sử. Ngày 12/11/2026, năm bộ kiểm thử backend đạt 162 tests, 940 assertions; audit CSDL MySQL đạt 78 mục, không có lỗi; build giao diện thành công. Các kiểm thử chức năng dùng SQLite trong bộ nhớ, còn audit cấu trúc/dữ liệu được thực hiện trên MySQL thực tế của máy phát triển.

**Kế hoạch tiếp theo:** Em tiếp tục nghiệm thu giao diện theo ba vai trò, chuẩn bị ảnh và kịch bản demo, rà chất lượng dữ liệu thử, bổ sung dữ liệu khảo sát và hoàn thiện tài liệu. Phần khoanh ranh giới Hòa Thuận đang chờ xác minh nguồn dữ liệu và phạm vi.

**Khó khăn:** Cần xác minh dữ liệu khảo sát và nguồn ranh giới; địa chỉ localhost trên máy phát triển đang dẫn tới XAMPP nên demo sử dụng 127.0.0.1. Chưa hoàn tất nghiệm thu giao diện trong lần rà soát này.

**Đề xuất:** Xin giảng viên góp ý phạm vi địa bàn, yêu cầu khoanh vùng và tiêu chí dữ liệu khảo sát để hoàn thiện phần còn lại đúng đề cương.
