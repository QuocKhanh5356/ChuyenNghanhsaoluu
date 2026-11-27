# Cơ sở dữ liệu đồ án địa điểm tiện ích cộng đồng

Cập nhật 11/11/2026, đối chiếu trực tiếp mã nguồn ZIP hiện tại và migration chốt cấu trúc CSDL. Tài liệu mô tả cấu trúc sau khi chạy migration auth_version, không khẳng định đã kiểm tra trực tiếp MySQL trên máy người dùng.

Bổ sung kiểm chứng ngày 12/11/2026: tất cả migration đã chạy; audit trực tiếp MySQL với `--require-mysql --check-files` đạt 78 mục, không lỗi và không bỏ qua. Xem [bản tiến độ tuần 3](Tien_do_tuan3_20261112.md) để phân biệt audit MySQL, test SQLite và nghiệm thu giao diện còn lại.

## Kết quả rà soát mã nguồn

Có 5 bảng nghiệp vụ: users, categories, places, place_images, moderation_logs. Quan hệ và các trường hiện tại đủ cho tra cứu, đóng góp, kiểm duyệt và quản lý trạng thái tài khoản. Không cần tạo lại database hoặc thêm bảng chỉ để khóa/mở tài khoản. Migration chốt ngày 11/11 đổi tên bảng lịch sử `place_reviews` thành `moderation_logs` để khớp đề cương, giữ toàn bộ dữ liệu; đồng thời bổ sung một số ràng buộc DB cho ảnh và nhật ký kiểm duyệt.

Ngoài các bảng nghiệp vụ, Laravel còn có các bảng phục vụ phiên, đặt lại mật khẩu, cache và hàng đợi như sessions, password_reset_tokens, cache, cache_locks, jobs, job_batches, failed_jobs. sessions.user_id trong migration hiện tại là cột có index, không có ràng buộc FOREIGN KEY; không được vẽ nhầm nó thành khóa ngoại đã triển khai.

## Sơ đồ quan hệ

![Sơ đồ quan hệ các bảng nghiệp vụ](So_do_CSDL_20261111.svg)

PK là khóa chính, FK là khóa ngoại, UQ là duy nhất. Mũi tên đi từ bảng được tham chiếu đến bảng chứa FK; nhãn 1:N có nghĩa một bản ghi phía cha có thể được nhiều bản ghi phía con tham chiếu, không bắt buộc phải có bản ghi con. reviewed_by của places cho phép NULL khi chưa duyệt. Sơ đồ chỉ hiển thị khóa và một số trường chính; xem từ điển dưới đây để đối chiếu đầy đủ.

Có thể mở So_do_CSDL_20261111.png để chèn vào Word; SVG giữ chất lượng khi phóng to. Tệp .dot là mã nguồn sơ đồ.

## Quan hệ và quy tắc toàn vẹn

| Bảng con và cột | Tham chiếu | Khi xóa bản ghi cha |
|---|---|---|
| places.category_id | categories.id | RESTRICT |
| places.submitted_by | users.id | RESTRICT |
| places.reviewed_by | users.id | RESTRICT; cột cho phép NULL |
| place_images.place_id | places.id | RESTRICT |
| moderation_logs.place_id | places.id | RESTRICT |
| moderation_logs.reviewed_by | users.id | RESTRICT |

places dùng xóa mềm. Ảnh và lịch sử được giữ khi điểm vào thùng rác; quyền đọc ảnh vẫn được kiểm tra theo người dùng và trạng thái địa điểm. Gói chưa có xóa cứng tài khoản hoặc địa điểm. Một user có thể vừa là người gửi vừa là người duyệt ở các bản ghi khác nhau; FK chỉ kiểm tra tồn tại, backend kiểm tra người quyết định có quyền admin.

UNIQUE đã có ở users.email, categories.slug, place_images.path, cặp place_images(place_id, sort_order) và các khóa chính. Họ tên không được dùng làm định danh duy nhất vì nhiều người có thể cùng họ tên.

## Index đã có trong mã nguồn

| Bảng | Các cột theo thứ tự | Mục đích |
|---|---|---|
| places | status, is_public, deleted_at, category_id | Điều kiện công khai và phân loại |
| places | submitted_by, status | Truy vấn đề xuất theo chủ sở hữu và trạng thái |
| place_images | place_id, sort_order | Lấy ảnh theo địa điểm và thứ tự |
| moderation_logs | place_id, id | Lấy lịch sử của một địa điểm |

Khóa chính, UNIQUE và index phục vụ FK được hệ quản trị duy trì tương ứng. Chưa bổ sung index cho mọi ô tìm kiếm theo suy đoán; việc tìm chứa từ khóa với LIKE cần đo trên dữ liệu thực trước khi tối ưu.

## Từ điển dữ liệu

Các kiểu dưới đây mô tả migration MySQL. BOOLEAN được MySQL biểu diễn tương ứng bằng TINYINT(1). Hai cột created_at, updated_at do timestamps() tạo cho phép NULL ở mức schema, Eloquent thường tự gán khi lưu. Ràng buộc ghi rõ Backend/Validation thuộc lớp ứng dụng, không được xem là CHECK trong MySQL.

### users

| Trường | Kiểu | Cho phép NULL | Ràng buộc | Ý nghĩa |
|---|---|---|---|---|
| id | BIGINT UNSIGNED | Không | PK, tự tăng | Định danh tài khoản |
| name | VARCHAR(255) | Không | Đăng ký kiểm tra tối đa 100 ký tự | Họ tên, được phép trùng giữa các người |
| email | VARCHAR(255) | Không | UNIQUE; ứng dụng chuẩn hóa chữ thường và kiểm tra tối đa 254 ký tự | Định danh đăng nhập |
| email_verified_at | TIMESTAMP | Có | Chưa có luồng xác minh email trong phạm vi hiện tại | Thời gian xác minh nếu sử dụng |
| password | VARCHAR(255) | Không | Lưu giá trị băm, không lưu mật khẩu rõ | Mật khẩu băm |
| remember_token | VARCHAR(100) | Có | Đổi ngẫu nhiên khi khóa hoặc mở khóa | Vô hiệu cookie nhớ đăng nhập cũ; giao diện hiện tại chưa bật remember-me |
| role | ENUM('user','admin') | Không | Mặc định user; người đăng ký không được gán admin | Vai trò tài khoản |
| is_active | BOOLEAN | Không | Mặc định true | Trạng thái được phép đăng nhập |
| auth_version | BIGINT UNSIGNED | Không | Mặc định 0; tăng khi trạng thái thay đổi | Thu hồi phiên đăng nhập cũ |
| created_at / updated_at | TIMESTAMP | Có | Eloquent ghi khi tạo hoặc sửa | Thời gian tạo và cập nhật |

### categories

| Trường | Kiểu | Cho phép NULL | Ràng buộc | Ý nghĩa |
|---|---|---|---|---|
| id | BIGINT UNSIGNED | Không | PK, tự tăng | Định danh danh mục |
| name | VARCHAR(100) | Không | Validation tên bắt buộc | Tên loại tiện ích |
| slug | VARCHAR(120) | Không | UNIQUE | Mã phục vụ lọc và truy vấn |
| description | TEXT | Có | Không bắt buộc | Mô tả danh mục |
| is_active | BOOLEAN | Không | Mặc định true | Danh mục tắt làm điểm thuộc danh mục bị ẩn khỏi API công khai |
| created_at / updated_at | TIMESTAMP | Có | Eloquent quản lý | Thời gian tạo và cập nhật |

### places

| Trường | Kiểu | Cho phép NULL | Ràng buộc | Ý nghĩa |
|---|---|---|---|---|
| id | BIGINT UNSIGNED | Không | PK, tự tăng | Định danh địa điểm |
| category_id | BIGINT UNSIGNED | Không | FK categories.id, ON DELETE RESTRICT | Loại tiện ích |
| submitted_by | BIGINT UNSIGNED | Không | FK users.id, ON DELETE RESTRICT | Người gửi hoặc admin nhập trực tiếp |
| name | VARCHAR(200) | Không | Validation bắt buộc | Tên địa điểm |
| address | VARCHAR(500) | Không | Validation bắt buộc | Địa chỉ |
| description | TEXT | Có | Validation tối đa 5000 ký tự | Thông tin bổ sung |
| latitude | DECIMAL(9,6) | Không | CHECK -90 đến 90 | Vĩ độ được lấy từ chọn ghim |
| longitude | DECIMAL(9,6) | Không | CHECK -180 đến 180 | Kinh độ được lấy từ chọn ghim |
| status | ENUM('pending','approved','rejected') | Không | Mặc định pending | Trạng thái kiểm duyệt |
| is_public | BOOLEAN | Không | Mặc định false; CHECK chỉ true khi approved | Lựa chọn công khai |
| reviewed_by | BIGINT UNSIGNED | Có | FK users.id, ON DELETE RESTRICT | Người duyệt |
| reviewed_at | TIMESTAMP | Có | Ghi khi quyết định duyệt hoặc từ chối | Thời gian xử lý |
| rejection_reason | TEXT | Có | CHECK rejected phải có lý do không rỗng | Lý do từ chối |
| created_at / updated_at | TIMESTAMP | Có | Eloquent quản lý | Thời gian tạo và cập nhật |
| deleted_at | TIMESTAMP | Có | SoftDeletes | Có giá trị khi ở thùng rác |

### place_images

| Trường | Kiểu | Cho phép NULL | Ràng buộc | Ý nghĩa |
|---|---|---|---|---|
| id | BIGINT UNSIGNED | Không | PK, tự tăng | Định danh ảnh |
| place_id | BIGINT UNSIGNED | Không | FK places.id, ON DELETE RESTRICT | Địa điểm sở hữu ảnh |
| path | VARCHAR(255) | Không | UNIQUE; tên lưu UUID | Đường dẫn tương đối trong disk private |
| mime_type | VARCHAR(30) | Không | Backend + CHECK chỉ nhận image/jpeg, image/png, image/webp | MIME từ nội dung tệp |
| size | INT UNSIGNED | Không | Backend + CHECK giới hạn 1 đến 2097152 byte | Dung lượng ảnh |
| sort_order | TINYINT UNSIGNED | Không | CHECK 0 đến 2; UNIQUE cùng place_id | Thứ tự tối đa 3 ảnh |
| created_at / updated_at | TIMESTAMP | Có | Eloquent quản lý | Thời gian tạo và cập nhật |

### moderation_logs

| Trường | Kiểu | Cho phép NULL | Ràng buộc | Ý nghĩa |
|---|---|---|---|---|
| id | BIGINT UNSIGNED | Không | PK, tự tăng | Định danh lịch sử |
| place_id | BIGINT UNSIGNED | Không | FK places.id, ON DELETE RESTRICT | Địa điểm được xử lý |
| reviewed_by | BIGINT UNSIGNED | Không | FK users.id, ON DELETE RESTRICT | Admin quyết định |
| decision | ENUM('approved','rejected') | Không | Backend chỉ ghi khi điểm còn pending | Quyết định kiểm duyệt |
| reason | TEXT | Có | Backend + CHECK bắt buộc lý do không rỗng khi rejected | Lý do từ chối |
| created_at | TIMESTAMP | Không | Service gán now(); không có updated_at | Thời gian ghi lịch sử |

## Điều kiện công khai và kiểm duyệt

API công khai yêu cầu đồng thời status=approved, is_public=1, deleted_at IS NULL và category.is_active=1. Không phải cứ is_public=1 là được hiển thị. Khóa người gửi không tự thu hồi địa điểm đã được admin duyệt; admin dùng chức năng ẩn/xóa mềm để xử lý nội dung khi cần.

MySQL kiểm tra ở DB gồm bốn CHECK của `places`, ba CHECK của `place_images` (MIME, dung lượng, thứ tự) và CHECK bắt buộc lý do khi `moderation_logs.decision = rejected`. Trước khi thêm các ràng buộc mới, migration kiểm tra dữ liệu hiện có và dừng nếu phát hiện dữ liệu không hợp lệ; không tự sửa hoặc xóa dữ liệu.

Ảnh nằm tại storage/app/place-images, ngoài public. Chỉ route kiểm tra quyền được đọc ảnh. path không phải URL công khai hoặc tên tệp gốc của người gửi. Chủ ảnh được xác định qua places.submitted_by; không có cột uploaded_by riêng trong place_images hiện tại.

## Thu hồi phiên đăng nhập

users.auth_version mặc định 0; đăng nhập/đăng ký lưu phiên bản vào session. Mỗi lần trạng thái khóa/mở thực sự thay đổi, Service tăng auth_version và đổi remember_token. Middleware so sánh phiên bản session với bản ghi hiện tại; nếu khác thì đăng xuất và yêu cầu đăng nhập lại. Phiên cũ chưa có khóa auth_version được xem là version 0 để tương thích khi áp dụng migration, nhưng không thể tiếp tục sau một chu kỳ khóa/mở.

Mọi thay đổi trạng thái chạy trong transaction, khóa tập admin đang hoạt động theo thứ tự id trước khi kiểm tra actor và tài khoản đích. Actor được đọc và kiểm tra quyền lại trong transaction. Không cho tự khóa, không khóa admin hoạt động cuối cùng, không đổi role/password/email qua endpoint trạng thái. Request dùng CSRF và token phiên bản để ngăn biểu mẫu cũ; auth_version giúp phát hiện cả chu kỳ khóa rồi mở trong cùng một giây.

Đây là bảo vệ ở lớp ứng dụng. Người có quyền sửa SQL trực tiếp vẫn có thể vô hiệu tài khoản; không nên mô tả quy tắc “luôn còn một admin” là CHECK của database. Test SQLite không chứng minh hành vi khóa đồng thời của InnoDB; cần kiểm tra bổ sung trên MySQL nếu đánh giá trường hợp đồng thời.

## Kiểm tra trên cơ sở dữ liệu của máy phát triển

Chạy sau khi migration mới đã Ran:

```powershell
docker compose exec web php artisan app:audit-database --require-mysql --check-files
```

Lệnh chỉ đọc, không sửa bảng, bản ghi hoặc ảnh. Các mục kiểm tra gồm cột bắt buộc, PK, UNIQUE, FK RESTRICT, index, bản ghi mồ côi, trạng thái, tọa độ, lý do từ chối, email trùng sau chuẩn hóa, ảnh vượt giới hạn, đường dẫn ảnh và tệp ảnh. Với MySQL, lệnh đọc engine, collation mặc định, charset các cột văn bản và sự tồn tại/ENFORCED của các CHECK đã triển khai; nó không thử ghi dữ liệu sai để thực nghiệm CHECK.

Mỗi dòng có PASS, FAIL hoặc SKIP. FAIL cần xem xét nguyên nhân; lệnh không tự sửa. --require-mysql báo FAIL nếu đang trỏ SQLite. Bỏ --check-files thì kiểm tra tệp ảnh được SKIP. --json trả cùng kết quả dạng JSON, không xuất email, họ tên, mật khẩu, đường dẫn ảnh cụ thể hoặc thông số kết nối. Kiểm tra tệp chỉ đối chiếu tồn tại và dung lượng với DB, không quét mã độc hay xác minh nội dung ảnh thực tế.

Nếu thiếu bảng/cột, các mục phụ thuộc được SKIP thay vì truy vấn tiếp. Nếu không đọc được metadata hoặc không kết nối được, lệnh trả mã lỗi và hướng dẫn xem log cục bộ. Kết quả MySQL thật phải được chạy trên Docker của máy phát triển bằng lệnh trên và lưu lại làm minh chứng; môi trường đóng gói không thay thế kết quả đó.

## Phần chưa triển khai

Chưa có bảng areas và places.area_id. Chỉ thiết kế chúng khi đã xác minh nguồn ranh giới Hòa Thuận và cách cập nhật nguồn. Chưa có đánh giá, bình luận, tìm đường hoặc thống kê nâng cao. Không cần tạo các bảng này chỉ để tăng số bảng trong đồ án.

## Tài liệu kỹ thuật đối chiếu

- Laravel 13 Query Builder: https://laravel.com/framework/docs/13.x/queries
- Laravel Database Inspection: https://laravel.com/framework/docs/database
- MySQL 8.4 Locking Reads: https://dev.mysql.com/doc/refman/8.4/en/innodb-locking-reads.html
- MySQL 8.4 TABLE_CONSTRAINTS: https://dev.mysql.com/doc/refman/8.4/en/information-schema-table-constraints-table.html
