# Kịch bản nghiệm thu giao diện tuần 3

Mở `http://127.0.0.1:8080`. Dùng các tài khoản demo user/admin do người thực hiện quản lý; không ghi mật khẩu vào tài liệu hoặc ảnh. Dữ liệu thêm trong demo phải bắt đầu bằng `[MINH HỌA]` và có địa chỉ/mô tả ghi rõ mô phỏng.

Đây là danh sách thao tác cần thực hiện, chưa phải biên bản kiểm thử đạt. Các bộ test tự động đã chạy được ghi riêng trong [bản tiến độ](Tien_do_tuan3_20261112.md).

## Kịch bản chính

| Bước | Vai trò và thao tác | Kết quả mong đợi | Kết quả thực tế |
|---|---|---|---|
| 1 | Khách mở trang chủ, tìm ATM và lọc loại ATM | Danh sách và marker tương ứng kết quả; không xuất hiện điểm khác loại | Chưa thực hiện trên UI |
| 2 | Khách chọn marker và xem chi tiết | Hiện đúng tên, địa chỉ, mô tả, ảnh được công khai | Chưa thực hiện trên UI |
| 3 | User đăng nhập, gửi điểm `[MINH HỌA] Demo duyệt tuần 3`, chọn vị trí và ảnh hợp lệ | Gửi thành công, trạng thái chờ duyệt; xuất hiện trong Đề xuất của tôi | Chưa thực hiện trên UI |
| 4 | Khách tìm đề xuất mới và thử mở URL ảnh của nó | Không tìm thấy điểm; ảnh chưa công khai bị chặn | Chưa thực hiện trên UI |
| 5 | Admin mở hàng đợi, kiểm tra vị trí/ảnh, duyệt và bật công khai | Trạng thái đã duyệt, có lịch sử xử lý | Chưa thực hiện trên UI |
| 6 | Khách tìm lại điểm vừa duyệt | Điểm xuất hiện trên danh sách và bản đồ; xem được ảnh | Chưa thực hiện trên UI |
| 7 | User gửi điểm thứ hai `[MINH HỌA] Demo từ chối tuần 3` | Điểm thứ hai chờ duyệt | Chưa thực hiện trên UI |
| 8 | Admin từ chối điểm thứ hai, nhập lý do mô phỏng | Lưu trạng thái từ chối và lịch sử; không công khai | Chưa thực hiện trên UI |
| 9 | User xem điểm thứ hai | Thấy lý do từ chối; user khác không xem được chi tiết riêng | Chưa thực hiện trên UI |

## Các tình huống bổ sung

- [ ] Bỏ trống tên hoặc không chọn vị trí: form báo lỗi, không lưu đề xuất.
- [ ] Tải quá 3 ảnh hoặc ảnh quá 2 MB: bị từ chối, có thông báo.
- [ ] Từ chối không có lý do: không lưu quyết định.
- [ ] User truy cập quản trị: bị chặn.
- [ ] Admin ẩn điểm demo đã duyệt: khách không thấy điểm/ảnh; khôi phục sau xóa mềm vẫn giữ ẩn. Chỉ thao tác trên điểm demo được tạo cho buổi kiểm tra.
- [ ] Khóa tài khoản user demo: phiên cũ bị thu hồi; mở lại yêu cầu đăng nhập lại. Dùng tài khoản thử nghiệm, không khóa tài khoản đang dùng cho công việc khác.
- [ ] Mở giao diện trên điện thoại: form, danh sách và bản đồ sử dụng được.
- [ ] Tìm từ khóa không có kết quả: hiển thị trạng thái trống rõ ràng.

## Ảnh cần lưu cùng báo cáo

1. Trang tra cứu có danh sách và bản đồ.
2. Chi tiết một địa điểm có dữ liệu rõ ràng.
3. Form gửi đề xuất có vị trí và ảnh xem trước.
4. Đề xuất của tôi có trạng thái.
5. Màn hình admin kiểm tra đề xuất và quyết định.
6. Địa điểm vừa duyệt xuất hiện công khai.
7. Đề xuất từ chối và lý do người gửi nhìn thấy.

Sau mỗi thao tác, ghi thực tế đạt/lỗi và tên ảnh minh chứng. Chỉ chuyển các ô chưa thực hiện sang đạt khi đã quan sát kết quả. Không đưa email cá nhân, mật khẩu, cookie hoặc dữ liệu riêng của người khác vào ảnh.
