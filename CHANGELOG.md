# Nhật ký thay đổi

Theo [Keep a Changelog](https://keepachangelog.com/vi/1.1.0/) và [Semantic Versioning](https://semver.org/lang/vi/).

## [Chưa phát hành]

### Thêm

- Danh sách và bảng kéo thả, chi tiết việc với nhiều người làm, việc con, nhãn, tệp đính kèm, bình luận, nhắc tên, lịch sử và việc lặp lại.
- Tài liệu trong dự án, tìm kiếm toàn workspace, hộp thư, thùng rác 30 ngày.
- Workspace, thư mục, dự án chung và riêng tư, phân quyền hai lớp, lời mời qua email hoặc liên kết.
- Kết nối AI qua MCP và đồng bộ một chiều từ ClickUp.
- Giao diện, thư và thông báo lỗi bằng tiếng Anh. Mỗi người tự chọn ngôn ngữ; `APP_LOCALE` là mặc định của máy chủ.
- Nút **Hoàn tác** ngay trên thông báo sau khi xoá việc.
- Trang dự án tự cập nhật thay đổi của người khác mỗi 15 giây.
- Thanh tiến độ ba bước khi đồng bộ ClickUp, và tự đồng bộ mỗi 5 phút.
- Tải ảnh riêng làm ảnh đại diện; ảnh tự cắt vuông và thu nhỏ trước khi gửi.
- Tự xoá tài khoản trong trang Tài khoản.
- `REGISTRATION_ENABLED=false` để chỉ người được mời tạo được tài khoản.
- `TRUSTED_PROXIES` để chạy sau reverse proxy có HTTPS.

### Thay đổi

- Trang dự án và chi tiết việc có đường dẫn workspace / thư mục / dự án.
- Trang dự án có Danh sách, Bảng và Tài liệu là các tab, tiêu đề cột ghim khi cuộn, và nhớ nhóm nào đang thu gọn.
- Cài đặt chia thành từng mục; thành viên, thùng rác, việc của tôi và trang quản trị dùng chung một kiểu bảng.
- Xoá thư mục thì các dự án bên trong vào thùng rác cùng lúc.
- Ngày bắt đầu và hạn chót nằm cùng một hàng trong chi tiết việc.
- Thông báo dùng vue-sonner, nằm ở góc phải trên; nhiều cái thì xếp chồng, rê chuột để xem đủ, vuốt để tắt.
- Trang tài khoản, kết nối AI và quản trị giữ nguyên workspace đang mở ở thanh bên.

### Sửa lỗi

- Tab mở từ trước khi cập nhật máy chủ: tệp vừa tải lên không hiện, thay đổi của việc nhảy về giá trị cũ dù đã lưu, và tài liệu tự lưu báo nhầm là người khác vừa sửa.

### Bảo mật

- Gửi Content-Security-Policy, X-Frame-Options, Referrer-Policy, và Strict-Transport-Security khi dùng HTTPS.
