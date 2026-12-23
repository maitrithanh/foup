# Nhật ký thay đổi

Theo [Keep a Changelog](https://keepachangelog.com/vi/1.1.0/) và [Semantic Versioning](https://semver.org/lang/vi/).

## [Chưa phát hành]

### Thêm

- Danh sách và bảng kéo thả, chi tiết việc với nhiều người làm, việc con, nhãn, tệp đính kèm, bình luận, nhắc tên, lịch sử và việc lặp lại.
- Tài liệu trong dự án, tìm kiếm toàn workspace, hộp thư, thùng rác 30 ngày.
- Workspace, thư mục, dự án chung và riêng tư, phân quyền hai lớp, lời mời qua email hoặc liên kết.
- Kết nối AI qua MCP và đồng bộ một chiều từ ClickUp.
- Giao diện, thư và thông báo lỗi bằng tiếng Anh. Mỗi người tự chọn ngôn ngữ; `APP_LOCALE` là mặc định của máy chủ.
- Tự xoá tài khoản trong trang Tài khoản.
- `REGISTRATION_ENABLED=false` để chỉ người được mời tạo được tài khoản.
- `TRUSTED_PROXIES` để chạy sau reverse proxy có HTTPS.

### Thay đổi

- Trang dự án có đường dẫn thư mục, Danh sách, Bảng và Tài liệu là các tab, tiêu đề cột ghim khi cuộn, và nhớ nhóm nào đang thu gọn.
- Cài đặt chia thành từng mục; thành viên, thùng rác, việc của tôi và trang quản trị dùng chung một kiểu bảng.
- Xoá thư mục thì các dự án bên trong vào thùng rác cùng lúc.
- Ngày bắt đầu và hạn chót nằm cùng một hàng trong chi tiết việc.
- Thông báo dùng vue-sonner, nằm ở góc phải trên; rê chuột để dừng, vuốt để tắt.
- Trang tài khoản, kết nối AI và quản trị giữ nguyên workspace đang mở ở thanh bên.

### Bảo mật

- Gửi Content-Security-Policy, X-Frame-Options, Referrer-Policy, và Strict-Transport-Security khi dùng HTTPS.
