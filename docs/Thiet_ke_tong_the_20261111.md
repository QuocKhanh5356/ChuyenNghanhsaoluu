# Thiết kế tổng thể — Địa điểm tiện ích cộng đồng

**Đề tài:** Xây dựng ứng dụng Web quản lý và chia sẻ địa điểm tiện ích cộng đồng.

**Phiên bản:** Dự thảo đối chiếu với mã nguồn sau gói quản lý tài khoản và rà soát cơ sở dữ liệu ngày 11/11/2026. Gói quản trị cơ bản trước đó đã được người dùng kiểm tra thành công trên Docker. Cần rà lại với đề cương và yêu cầu chính thức của giảng viên trước khi dùng làm bản nộp cuối cùng.

## 1. Bài toán và phạm vi

Hệ thống giúp khách tìm kiếm địa điểm tiện ích qua danh sách và bản đồ. Người dùng có tài khoản sẽ đóng góp những điểm còn thiếu; quản trị viên kiểm tra thông tin trước khi cho hiển thị. Phạm vi khảo sát do nhóm dự án lựa chọn trong khu vực Trà Vinh cũ. Ranh giới của khu vực Hòa Thuận cần được xác minh bằng nguồn dữ liệu phù hợp trước khi triển khai khoanh vùng.

Những địa điểm mang nhãn **[MINH HỌA]** chỉ phục vụ kiểm thử. Việc dữ liệu nằm trong MySQL không làm cho tên, địa chỉ hoặc tọa độ mô phỏng trở thành dữ liệu khảo sát thực tế.

## 2. Nhóm sử dụng và chức năng

Khách là người chưa đăng nhập; không có giá trị `guest` trong cột role của users. Tài khoản trong database có role `user` hoặc `admin` và trạng thái `is_active`.

| Mã | Chức năng | Khách | User | Admin | Trạng thái mã nguồn |
|---|---|---|---|---|---|
| F01 | Danh sách/bản đồ địa điểm công khai | Có | Có | Có | Đã có |
| F02 | Tìm theo tên/địa chỉ, lọc loại, phân trang | Có | Có | Có | Đã có |
| F03 | Xem chi tiết địa điểm công khai | Có | Có | Có | Đã có tên, địa chỉ, loại, mô tả và ảnh được công khai |
| F04 | Đăng ký tài khoản user | Có | — | — | Đã có |
| F05 | Đăng nhập/đăng xuất, xem tài khoản | Đăng nhập | Có | Có | Đã có |
| F06 | Thêm/sửa, bật/tắt danh mục | — | — | Có | Đã có |
| F07 | Xóa danh mục chưa có địa điểm | — | — | Có | Đã có |
| F08 | Thêm/sửa địa điểm trực tiếp | — | — | Có | Đã có |
| F09 | Bật/tắt công khai, xóa mềm, khôi phục điểm | — | — | Có | Đã có |
| F10 | Gửi đề xuất địa điểm, chọn vị trí, tải ảnh | — | Có | Có | Đã triển khai |
| F11 | Theo dõi đề xuất của chính mình | — | Có | Có đề xuất của mình và hàng đợi | Đã triển khai |
| F12 | Duyệt/từ chối đề xuất và ghi lịch sử | — | — | Có | Đã triển khai |
| F13 | Khóa/mở tài khoản qua màn hình quản trị | — | — | Có | Đã có tìm kiếm, lọc, khóa/mở và thu hồi phiên cũ |
| F14 | Chọn vùng và khoanh ranh giới Hòa Thuận | Có | Có | Có | Chưa triển khai; cần xác minh ranh giới |

Đánh giá, bình luận và tìm đường có thể được xem xét sau khi hoàn thành các chức năng chính trong đề cương.

## 3. Công nghệ và tổ chức ứng dụng

| Phần | Lựa chọn trong dự án | Vai trò |
|---|---|---|
| Backend | Laravel/PHP | Nhận yêu cầu, xác thực, kiểm tra quyền, xử lý nghiệp vụ và trả Blade/JSON |
| Database | MySQL | Lưu tài khoản, danh mục, địa điểm và ảnh và lịch sử duyệt |
| Giao diện | Blade, CSS, Bootstrap và JavaScript | Biểu mẫu, danh sách, trang tài khoản và quản trị |
| Bản đồ | Leaflet và ảnh bản đồ nền OpenStreetMap | Hiển thị nền, marker và chọn vị trí |
| Build | Vite/npm | Đóng gói CSS và JavaScript |
| Môi trường | Docker | Chạy web PHP/Apache và MySQL; phpMyAdmin là công cụ quản lý database |

Ứng dụng tổ chức theo **MVC của Laravel, kết hợp Service cho xử lý nghiệp vụ nhiều bước**:

- View ở `resources/views` hiển thị trang. JavaScript ở `resources/js` điều khiển bản đồ, gọi API và phản hồi thao tác.
- Routes và Controller nhận yêu cầu, điều phối xử lý, trả trang hoặc JSON.
- Form Request kiểm tra dữ liệu và quyền gửi biểu mẫu.
- `AdminPlaceService`, `AdminCategoryService` quản lý các quy tắc lưu, công khai, xóa/khôi phục trong transaction.
- `ProposalService` tạo đề xuất và lưu ảnh riêng tư, dọn ảnh nếu transaction thất bại. `ProposalReviewService` duyệt/từ chối và ghi lịch sử trong cùng transaction.
- `AdminAccountService` khóa/mở tài khoản, bảo vệ admin cuối cùng và tăng auth_version để thu hồi phiên cũ. Lệnh `app:audit-database` chỉ đọc cấu trúc/dữ liệu để đối chiếu.
- Models Eloquent mô tả dữ liệu, quan hệ và truy vấn MySQL.
- Middleware kiểm tra đăng nhập, trạng thái hoạt động và quyền admin.

Các thành phần này không tương ứng một-một với container. Container web chạy các thành phần Laravel; MySQL chạy trong container database.

## 4. Thiết kế dữ liệu đang triển khai

```mermaid
erDiagram
    PLACES ||--o{ PLACE_IMAGES : has
    PLACES ||--o{ MODERATION_LOGS : records
    USERS ||--o{ MODERATION_LOGS : decides
    USERS ||--o{ PLACES : submits
    USERS o|--o{ PLACES : reviews
    CATEGORIES ||--o{ PLACES : groups
    USERS {
        bigint id PK
        string name
        string email UK
        string password
        enum role
        boolean is_active
        bigint auth_version
    }
    CATEGORIES {
        bigint id PK
        string name
        string slug UK
        text description
        boolean is_active
    }
    PLACE_IMAGES {
        bigint id PK
        bigint place_id FK
        string path UK
        string mime_type
        integer size
        integer sort_order
    }
    MODERATION_LOGS {
        bigint id PK
        bigint place_id FK
        bigint reviewed_by FK
        enum decision
        text reason
        timestamp created_at
    }
    PLACES {
        bigint id PK
        bigint category_id FK
        bigint submitted_by FK
        bigint reviewed_by FK
        string name
        string address
        text description
        decimal latitude
        decimal longitude
        enum status
        boolean is_public
        timestamp reviewed_at
        text rejection_reason
        timestamp deleted_at
    }
```

Các bảng có timestamps tương ứng trong migrations. `reviewed_by`, `reviewed_at`, `rejection_reason` có thể null theo trạng thái. Địa điểm dùng xóa mềm; xóa mềm không làm mất khóa ngoại liên kết với danh mục hoặc tài khoản.

| Ràng buộc | Cách áp dụng |
|---|---|
| Email không trùng | Kiểm tra đăng ký và UNIQUE của users.email |
| Slug danh mục không trùng | Form Request và UNIQUE của categories.slug |
| Trạng thái địa điểm | `pending`, `approved`, `rejected` |
| Công khai | MySQL CHECK yêu cầu is_public=0 hoặc status=approved |
| Từ chối | MySQL CHECK yêu cầu lý do từ chối có nội dung |
| Vị trí | MySQL CHECK và validation giới hạn latitude -90..90, longitude -180..180 |
| Xóa danh mục | Chỉ xóa khi không có địa điểm liên quan, kể cả điểm đã xóa mềm; khóa ngoại RESTRICT tiếp tục bảo vệ quan hệ |

Điều kiện của API công khai:

```text
status = approved
AND is_public = 1
AND deleted_at IS NULL
AND category.is_active = 1
```

Tọa độ vẫn được lưu để vẽ marker. Biểu mẫu quản trị dùng thao tác chọn vị trí trên bản đồ; người dùng không phải nhập hai ô tọa độ số.

## 5. Ảnh, lịch sử duyệt và phần khu vực còn lại

| Bảng | Trường chính | Trạng thái |
|---|---|---|
| place_images | id, place_id, path, mime_type, size, sort_order, created_at, updated_at | Đã triển khai; chủ ảnh xác định qua places.submitted_by |
| moderation_logs | id, place_id, reviewed_by, decision, reason, created_at | Đã triển khai; decision là approved/rejected; không có route sửa/xóa lịch sử |
| areas | Thiết kế dự kiến: id, parent_id, code, name, boundary_geojson, source_reference, source_date, timestamps | Chưa tạo; chỉ triển khai sau khi xác minh nguồn ranh giới |

Ảnh nằm ở `storage/app/place-images`, ngoài public và ngoài local disk có route serve. Chỉ route `/place-images/{image}` được cấp quyền đọc. Chủ đề xuất và admin được đọc ảnh pending/rejected; khách và user khác nhận 404. Ảnh public cũng kiểm tra lại đầy đủ điều kiện công khai của địa điểm mỗi lần tải. Ảnh điểm đã xóa mềm chỉ admin xem được. Cache-Control là private/no-store để hạn chế giữ bản sao sau khi ẩn.

Mỗi đề xuất tối đa 3 ảnh JPEG/PNG/WebP, mỗi ảnh tối đa 2048 KB; mỗi chiều tối đa 6000 px. Kiểm tra nội dung MIME, định dạng ảnh, đuôi tệp và dung lượng ở backend. Tên lưu là UUID; không dùng tên hoặc đường dẫn do trình duyệt gửi. Không phục vụ SVG/GIF/HTML. Ảnh được lưu nguyên nội dung hợp lệ, chưa có bước xóa EXIF hoặc quét mã độc chuyên dụng.

Migration chốt ngày 11/11 đổi tên bảng lịch sử cũ `place_reviews` thành `moderation_logs` để khớp đề cương và giữ nguyên dữ liệu. Migration đồng thời bổ sung UNIQUE `(place_id, sort_order)` cho ảnh và các CHECK MySQL về MIME, dung lượng, thứ tự ảnh và lý do từ chối. Lịch sử và ảnh vẫn đi cùng địa điểm khi xóa mềm/khôi phục; chưa có luồng xóa cứng.

## 6. Quy trình sử dụng

### Tra cứu đang có

1. Khách mở trang chủ; JavaScript tải danh mục và `/api/places`.
2. Backend áp dụng điều kiện công khai, bộ lọc và phân trang, rồi trả các trường được phép công khai.
3. Danh sách và marker vẽ cùng một trang kết quả. Xem chi tiết gọi lại API để lấy mô tả mới nhất.
4. API lỗi thì thông báo và cho thử lại; database trống thì hiển thị trạng thái trống. Không dùng dữ liệu JavaScript giả để che lỗi API.

### Admin trực tiếp thêm điểm trong gói này

1. Admin mở biểu mẫu, chọn danh mục, nhập thông tin và chọn điểm trên bản đồ.
2. Backend kiểm tra quyền, dữ liệu và trạng thái danh mục.
3. Service tạo địa điểm approved, gắn người nhập/người xác nhận là admin hiện tại.
4. Nếu admin chọn công khai và danh mục hoạt động, điểm được API công khai trả về; nếu không thì điểm được giữ ẩn.

Khi sửa điểm pending/rejected đã có, Service giữ nguyên trạng thái duyệt. Chỉnh sửa thông tin không tự biến đề xuất thành approved.

### Luồng đóng góp và kiểm duyệt đã triển khai

1. User đăng nhập, gửi đề xuất. Backend tự gán submitted_by, status=pending và is_public=0.
2. User xem đề xuất của chính mình; không dùng ID để truy cập đề xuất của người khác.
3. Admin mở hàng đợi và kiểm tra thông tin/ảnh/vị trí.
4. Duyệt: cập nhật approved, người/thời gian duyệt và lựa chọn công khai; ghi moderation_logs trong cùng transaction.
5. Từ chối: cập nhật rejected, is_public=0, lý do, người/thời gian xử lý và bản ghi lịch sử trong cùng transaction.
6. Trước khi xử lý, đọc/khóa lại bản ghi và kiểm tra còn pending, tránh hai quyết định mâu thuẫn.

```mermaid
stateDiagram-v2
    [*] --> Pending: User gửi đề xuất
    Pending --> ApprovedHidden: Admin duyệt, giữ ẩn
    Pending --> Public: Admin duyệt và công khai
    Pending --> Rejected: Admin từ chối có lý do
    ApprovedHidden --> Public: Bật công khai
    Public --> ApprovedHidden: Tắt công khai
    Public --> Trash: Xóa mềm
    ApprovedHidden --> Trash: Xóa mềm
    Trash --> ApprovedHidden: Khôi phục
```

Trong sơ đồ, Public là approved + is_public=1; ApprovedHidden là approved + is_public=0. Tên các trạng thái sơ đồ không phải giá trị enum mới trong database. Chuyển Pending sang Approved/Rejected được thực hiện ở màn hình Kiểm duyệt đề xuất. Phần Trash trong sơ đồ minh họa điểm đã approved; nếu admin xóa/khôi phục một điểm pending/rejected thì status cũ được giữ, is_public luôn false sau khôi phục.

## 7. Thiết kế màn hình

| Nhóm | Màn hình | Thông tin và thao tác |
|---|---|---|
| Công khai | Trang tra cứu | Từ khóa, loại, danh sách, bản đồ, phân trang, chi tiết, tải/trống/lỗi |
| Tài khoản | Đăng nhập/đăng ký/tài khoản | Email, mật khẩu, thông tin cá nhân, vai trò, đăng xuất |
| Admin hiện tại | Tài khoản | Tìm theo tên/email, lọc vai trò/trạng thái, khóa/mở; không tự khóa, giữ admin hoạt động |
| Admin hiện tại | Tổng quan | Số điểm đang quản lý/công khai, số danh mục và thùng rác |
| Admin hiện tại | Danh mục | Tìm kiếm, thêm/sửa, bật/tắt và xóa danh mục chưa sử dụng |
| Admin hiện tại | Địa điểm | Bộ lọc, thêm/sửa thông tin, chọn bản đồ, bật/tắt công khai, chuyển vào thùng rác |
| Admin hiện tại | Thùng rác | Xem điểm đã xóa mềm, khôi phục ở chế độ ẩn |
| User hiện tại | Gửi đề xuất | Tên, loại, địa chỉ, mô tả, điểm trên bản đồ, ảnh và nút gửi |
| User hiện tại | Đề xuất của tôi | Trạng thái, thời gian gửi và lý do từ chối nếu có |
| Admin hiện tại | Hàng đợi kiểm duyệt | Chi tiết, ảnh, vị trí, duyệt/từ chối, lý do và lịch sử |

Các màn hình hiện có dùng cùng layout, màu sắc và điều hướng. Trên điện thoại, danh sách quản trị có vùng cuộn ngang riêng; form và bản đồ chuyển thành một cột.

## 8. Quy tắc cập nhật và kiểm thử

- Mọi route quản trị nằm trong nhóm đăng nhập + admin, kiểm tra quyền trước khi nạp bản ghi quản trị. Tài khoản bị khóa sẽ bị hủy phiên ở yêu cầu tiếp theo.
- Biểu mẫu thay đổi dữ liệu dùng POST/PUT/PATCH/DELETE và bảo vệ CSRF; không dùng GET để ghi dữ liệu.
- Service dùng transaction và khóa bản ghi khi cập nhật. Token phiên bản biểu mẫu giúp phát hiện bản ghi bị sửa sau khi trang được mở; biểu mẫu cũ phải tải lại trước khi lưu.
- Điểm xóa mềm được ẩn khỏi API. Khôi phục luôn giữ is_public=0 để admin kiểm tra trước khi công khai lại.
- Public API không trả thông tin tài khoản hoặc ghi chú kiểm duyệt nội bộ.
- Test tự động dùng SQLite trong bộ nhớ có chốt kiểm tra cấu hình; không chạy migrate:fresh trên MySQL của đồ án. Cần kiểm tra bổ sung trên MySQL thật về CHECK, khóa đồng thời, khóa ngoại và tìm kiếm theo collation.

Luồng demo của gói quản trị: admin thêm điểm [MINH HỌA] trên bản đồ → bật công khai → khách thấy ở danh sách/marker/chi tiết → admin ẩn → khách không thấy → xóa mềm/khôi phục → kiểm tra điểm vẫn ẩn sau khôi phục.

## 9. Việc tiếp theo

1. Đã xác nhận toàn bộ migration và audit MySQL ngày 12/11/2026 (78 mục đạt, không lỗi/bỏ qua); bộ test tài khoản đạt 41 tests/210 assertions. Tiếp tục nghiệm thu giao diện khóa/mở tài khoản và thu hồi phiên cũ theo kịch bản demo.
2. Rà tài liệu này với đề cương, đặc biệt phạm vi ảnh, kiểm duyệt và khu vực; cập nhật vào báo cáo giai đoạn 1.
3. Kiểm tra luồng user gửi ảnh → admin duyệt/từ chối → khách tra cứu và user xem kết quả trên máy phát triển. Gói này chưa cho user sửa/gửi lại cùng một đề xuất; có thể gửi đề xuất mới sau khi bổ sung thông tin.
4. Xác minh nguồn dữ liệu ranh giới, sau đó triển khai chọn vùng và khoanh vùng.
5. Hoàn thiện dữ liệu khảo sát, kiểm thử đầy đủ ba actor, báo cáo và kịch bản bảo vệ.

## 10. Đối chiếu cơ sở dữ liệu và khóa tài khoản

Từ điển dữ liệu và sơ đồ chi tiết nằm trong Co_so_du_lieu_20261111.md cùng thư mục. users.auth_version mặc định 0, tăng khi khóa/mở thực sự thay đổi. Session giữ phiên bản khi đăng nhập; middleware chặn phiên khác phiên bản hiện tại, kể cả sau khi tài khoản đã được mở lại. Phiên cũ chưa có stamp được xem là 0 để tương thích triển khai. Service đọc và kiểm tra lại actor trong transaction, không chỉ dựa vào trạng thái đã nạp ở middleware.

Không cần tạo bảng mới cho thao tác khóa/mở. `users.auth_version` phục vụ thu hồi phiên và migration 11/11 chỉ đổi tên bảng lịch sử/bổ sung ràng buộc, không reset dữ liệu. Tài liệu này phản ánh mã nguồn hiện tại; xác nhận cấu trúc và dữ liệu MySQL thật cần kết quả lệnh audit trên máy phát triển. Kiểm tra SQLite và rà soát mã chưa chứng minh khóa đồng thời hoặc CHECK đang hoạt động trên MySQL.
