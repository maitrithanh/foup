# Chính sách bảo mật

*English: please report vulnerabilities privately through [GitHub Security Advisories](https://github.com/maitrithanh/foup/security/advisories/new), not in public issues.*

## Báo lỗ hổng

Hãy gửi riêng qua [GitHub Security Advisories](https://github.com/maitrithanh/foup/security/advisories/new), đừng mở issue công khai. Nên kèm:

- phiên bản (`git rev-parse --short HEAD`) và cách cài;
- các bước làm lại, hoặc đoạn mã chứng minh;
- người tấn công làm được gì và cần quyền gì.

Dự án do tình nguyện viên duy trì nên không cam kết thời hạn, nhưng lỗi bảo mật luôn được xử lý trước. Khi có bản vá, lỗ hổng được công bố kèm tên người báo nếu bạn đồng ý.

## Phiên bản được vá

Chỉ nhánh `main` và bản phát hành mới nhất.

## Những gì được xem là lỗ hổng

- Đọc hoặc sửa dữ liệu của workspace, dự án mà mình không có quyền, qua web, tệp đính kèm hay MCP.
- Chạy được mã trong trình duyệt người khác qua mô tả, tài liệu, bình luận hoặc tệp.
- Vượt qua đăng nhập, xác minh email, khoá tài khoản hoặc thu hồi mã truy cập.

Quản trị máy chủ có toàn quyền với database và tệp: đó là thiết kế, không phải lỗ hổng.
