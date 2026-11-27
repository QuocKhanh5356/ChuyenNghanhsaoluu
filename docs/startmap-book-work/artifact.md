# Hợp đồng tạo báo cáo StartMap

## Nguồn và phạm vi
Tham chiếu giữ nguyên: D:/SếpViet/Nhom4_N_tier.docx. SHA-256 và inventory đầy đủ nằm trong template-parts.json. Tham chiếu được xuất bằng Microsoft Word COM chỉ đọc thành template.pdf, ba trang đã xem ảnh template-1.png tới template-3.png. File có hai trang bìa và trang nội dung trống, không có sườn chương. Không có nội dung báo cáo nhóm N-tier để kế thừa.

## Bố cục nguồn
Ba section A4 dọc: 21.002625 x 29.703889 cm. Section 1 lề trái 3.5013, phải 2.0003, trên dưới 2.0003 cm; section 2 trái 3.5013, phải 1.5011; section 3 trái 3.0004, phải 2.0003. Nội dung mới dùng section 3. Header/footer nguồn cách mép 2 cm. Hai bìa có khung VML và logo TVU dạng JPEG; giữ cả hai cùng bố cục, bảng GVHD/SV, nơi và tháng năm. Nguồn dùng Times New Roman; trường/khoa 15 pt; tên đề tài 18 pt đậm ba dòng. NoiDung: căn đều, thụt đầu dòng 1.2 cm, cách trước/sau 6 pt, dòng 1.5. Heading 1 14 pt đậm đen giữa; Heading 2/3 đậm đen có numbering cũ.

## Slot và thay đổi được phép
- word/document.xml, hai paragraph chứa tên đề tài: thay đề tài không liên quan bằng ba dòng XÂY DỰNG WEBSITE TRA CỨU / VÀ ĐÓNG GÓP TIỆN ÍCH CỘNG ĐỒNG / STARTMAP TẠI KHU VỰC TRÀ VINH; dùng Title, cùng TNR 18 đậm đen, giữ hình học.
- Hai paragraph ĐỀ TÀI: thay BÁO CÁO ĐỒ ÁN; giữ cỡ và vị trí.
- Hai bảng bìa giữ nguyên TS. Thạch Kọng Saoane, Trần Quốc Khánh, MSSV 110123116 vì đúng thông tin người dùng trong mẫu.
- Giữ hai section bìa và khung/logo, không đưa khung vào nội dung.
- Xóa paragraph section trống thừa tạo trang 3 rỗng; giữ section cuối và thêm lời mở đầu, tóm tắt, mục lục, danh mục hình/bảng, sáu chương, tài liệu tham khảo và phụ lục.
- Không kế thừa chữ Nhóm 4; footer nội dung thay Trần Quốc Khánh và số trang. Giữ kiểu chữ đen và đường footer nguồn; bỏ đường nếu cấn số trang. Bìa không có footer.
- Nội dung theo NoiDung nhưng cỡ 13, thụt 0.8 cm; dòng 1.4, cách sau 5 pt để bảng và chú thích thoáng, phù hợp khổ A4. Đây là phần mở rộng vì nguồn không có văn bản mẫu. Dùng Heading 1/2/3 cùng TNR đen; bỏ numbering tự động cũ vì đánh số chương/mục rõ trong nội dung. H1 15 pt, H2 14 pt, H3 13 pt.
- Thêm section chính đánh số Ả Rập từ 1; phần đầu dùng số La Mã nhỏ. Chương mới bắt đầu trang mới. Không tạo trang ký, lời cam đoan hay đánh giá giáo viên giả định.
- Caption ảnh và bảng TNR 11.5 đen, canh giữa; caption bảng trước bảng, caption hình sau hình, không tách khỏi đối tượng. Bảng rộng 16 cm, lặp header, ô có padding, hàng không tách qua trang. Đồ thị/sơ đồ vẽ từ mã nguồn, không giả là giao diện đã triển khai; ảnh UI chụp website chạy thật ngày 16/11/2026.

## Inventory và bảo toàn
Preserve-only: word/media/image1.jpeg, word/theme/theme1.xml, word/fontTable.xml, word/numbering.xml, word/footnotes.xml, word/endnotes.xml, word/webSettings.xml. Editable: document.xml, styles.xml (chỉ heading/Title và style mới), settings.xml (refresh trường), footer1.xml, relationships để thêm media/section. Không có content control, comment, textbox chứa nội dung chương. Các VML khung và drawing logo trong hai bìa không viết lại. Python-docx được dùng trên bản sao nguồn vì cần thêm nội dung và media. Sau Word refresh, ghi nhận thay đổi metadata/package của Word và kiểm tra logo/VML, style, section bằng XML và ảnh.

## Kiểm tra giao file
So sánh SHA-256 file nguồn trước/sau. Xuất Word COM cập nhật TOC, số trang, danh mục; xuất PDF rồi Poppler thành ảnh để xem tất cả trang, vì renderer chuẩn thiếu LibreOffice trên Windows (đã chẩn đoán ở phiên trước). Kiểm tra không tràn, dòng/cột không đè, bảng không cắt, hình đọc được, mục lục khớp; không còn tên đề tài cũ, Nhóm 4 hoặc mật khẩu. Chỉ giao DOCX cuối, không giao ảnh/PDF kiểm tra.


## Hoàn tất
Bản cuối 55 trang, 17 hình, 21 bảng đánh số. Phần đầu i–vii, nội dung 1–46. Footer cách mép 1 cm để không cấn nội dung. TOC đã cập nhật trong Word và định dạng 12 pt dòng đơn; giữ cache, cho phép cập nhật thủ công. Các phần opaque đã khôi phục nguyên vẹn từ nguồn sau khi Word chuẩn hóa; file gốc giữ nguyên SHA-256. Mọi trang đã kiểm tra ảnh, các trang không đổi được đối chiếu pixel; trang 29 được xuất lại sau sửa câu về chỉ mục tọa độ. Không còn trang chỉ chứa hai dòng. Xem qa-complete.json và final-package-audit.json.
