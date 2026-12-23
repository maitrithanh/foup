# FoUp

Quản lý công việc tối giản cho nhóm nhỏ. Laravel 13, Inertia, Vue 3, Tailwind 4, Reka UI, MySQL.

## Chạy

```sh
mysql -uroot -e 'create database foup character set utf8mb4; create database foup_test character set utf8mb4'
composer setup               # cài gói, tạo .env, migrate, build
php artisan db:seed          # tuỳ chọn: dữ liệu demo
php artisan serve
```

Tài khoản demo, mật khẩu `password`: `an@foup.test` (chủ sở hữu, quản trị hệ thống), `binh@foup.test` (quản trị), `chi@foup.test` (thành viên), `dung@foup.test` (khách).

Cấp quyền quản trị hệ thống: `php artisan user:admin email@congty.vn`. Chạy test: `php artisan test` (dùng `foup_test`).

Bản đã cài từ trước: `composer install && npm install && php artisan migrate && php artisan storage:link && npm run build`.

## Thư mục, tài liệu, icon

- Thư mục gom nhiều dự án, mỗi dự án nằm trong tối đa một thư mục. Chủ sở hữu và quản trị tạo, sửa, xoá; xoá thư mục không xoá dự án. Thư mục không đổi quyền xem dự án.
- Mỗi dự án có tab Tài liệu, tự lưu khi gõ. Hai người sửa cùng lúc thì người lưu sau được báo, không ghi đè. Người xem chỉ đọc.
- Mô tả và tài liệu lưu dạng HTML, được lọc ở `App\Support\RichText` trước khi ghi.
- Hình vẽ tay nằm ở `public/brand/workspaces` và `public/brand/avatars` (1–16.webp). Icon tải lên nằm trong `storage/app/public`.

## Kết nối AI (MCP)

1. Chủ sở hữu hoặc quản trị bật **Kết nối AI (MCP)** trong Thành viên và cài đặt của workspace (mặc định tắt).
2. Mỗi người vào menu tài khoản → **Kết nối AI**, tạo mã truy cập rồi chép cấu hình cho Claude Code, Codex, Cursor hoặc VS Code.

Địa chỉ là `/mcp` (HTTP, header `Authorization: Bearer foup_…`). Công cụ AI có đúng quyền của người tạo mã, đọc và sửa được việc, bình luận, tài liệu, nhưng không xoá. Mã chỉ đọc không thấy các công cụ ghi. Khoá tài khoản, thu hồi mã hoặc tắt ở workspace đều có hiệu lực ngay. Khi chạy thật phải dùng HTTPS.

Chưa hỗ trợ OAuth, nên chưa thêm được vào claude.ai hay ChatGPT trên web. Công cụ nằm ở `app/Mcp/Tools`.

## Lời mời

Mời một email đã có tài khoản thì người đó thấy thông báo trong app (chuông ở thanh bên, trang "Bắt đầu"). Email chưa có tài khoản lúc mời thì phải mở liên kết. FoUp chưa xác minh email khi đăng ký, nên trước khi mở cho người ngoài cần bổ sung bước này.

## Đồng bộ ClickUp

Chủ sở hữu hoặc quản trị mở **Thành viên và cài đặt → Đồng bộ ClickUp**, dán mã API cá nhân (`pk_…`), chọn danh sách rồi bấm đồng bộ. Chỉ đọc từ ClickUp, không ghi ngược lại.

- Danh sách thành dự án, thư mục thành thư mục. Nhập tên việc, mô tả, checklist, trạng thái, ưu tiên, ngày, người làm, việc con và bình luận. Chưa nhập tệp đính kèm, thẻ (tag), trường tuỳ chỉnh, thời gian đã làm và ClickUp Docs.
- Chạy lại không tạo trùng. Việc đổi bên ClickUp thì bản ClickUp thắng; việc không đổi giữ nguyên sửa đổi trong FoUp. Việc đã xoá trong FoUp không nhập lại; việc xoá bên ClickUp vẫn còn trong FoUp.
- Người được ghép theo email. Ai chưa có tài khoản sẽ được giao việc ở lần đồng bộ sau khi tham gia workspace.
- Đồng bộ chạy ở tiến trình nền, không cần queue worker. Muốn tự chạy mỗi giờ thì bật lịch: `php artisan schedule:work`, hoặc cron `* * * * * php artisan schedule:run`.

## Phân quyền

| Vai trò workspace | Dự án chung | Dự án riêng tư | Thành viên, tạo dự án | Xoá, chuyển workspace |
|---|---|---|---|---|
| Chủ sở hữu | toàn quyền | toàn quyền | có | có |
| Quản trị | toàn quyền | toàn quyền | có | không |
| Thành viên | làm việc | khi được thêm | không | không |
| Khách | xem, bình luận khi được thêm | xem, bình luận khi được thêm | không | không |

Trong từng dự án, thành viên có thể được đặt làm Quản lý, Thành viên hoặc Người xem. Thành viên chỉ xoá được việc do mình tạo. Quy tắc nằm ở `Project::roleOf()` và `app/Policies`.

Quản trị hệ thống (`/admin`) khoá tài khoản và cấp quyền, nhưng không đọc được nội dung workspace nếu không phải thành viên.
