<div align="center">

**Tiếng Việt** · [English](README.en.md)

<img src="public/brand/foup-ribbon-v2.webp" width="88" alt="Logo FoUp">

# FoUp

**Quản lý công việc tối giản, tự lưu trữ, cho nhóm nhỏ.**

Danh sách, bảng kéo thả, tài liệu và phân quyền rõ ràng.<br>
Kết nối được với Claude Code, Codex, Cursor và VS Code qua MCP.

[![tests](https://github.com/maitrithanh/foup/actions/workflows/tests.yml/badge.svg)](https://github.com/maitrithanh/foup/actions/workflows/tests.yml)
[![Giấy phép MIT](https://img.shields.io/badge/license-MIT-1a5ce0)](LICENSE)
![PHP 8.4+](https://img.shields.io/badge/PHP-8.4%2B-777bb4?logo=php&logoColor=white)
![Laravel 13](https://img.shields.io/badge/Laravel-13-ff2d20?logo=laravel&logoColor=white)
![Vue 3](https://img.shields.io/badge/Vue-3-42b883?logo=vuedotjs&logoColor=white)
![Tailwind CSS 4](https://img.shields.io/badge/Tailwind_CSS-4-06b6d4?logo=tailwindcss&logoColor=white)

[Tính năng](#tính-năng) · [Cài đặt](#cài-đặt) · [Phân quyền](#phân-quyền) · [Kết nối AI](#kết-nối-ai-mcp) · [Đồng bộ ClickUp](#đồng-bộ-clickup) · [Đóng góp](#đóng-góp)

<picture>
  <source media="(prefers-color-scheme: dark)" srcset="docs/images/list-dark.webp">
  <img src="docs/images/list-light.webp" alt="Danh sách việc của một dự án, chia nhóm theo trạng thái, có cột người làm, hạn chót và ưu tiên">
</picture>

</div>

## Tính năng

- **Danh sách và bảng kéo thả.** Sửa người làm, hạn chót, ưu tiên ngay trên danh sách, không cần mở việc.
- **Chi tiết việc đầy đủ.** Nhiều người cùng làm, việc con, nhãn, tệp đính kèm, lịch sử thay đổi, mô tả định dạng được và hỗ trợ Markdown.
- **Việc lặp lại.** Làm xong thì lượt kế tiếp tự được tạo, theo ngày, tuần, tháng hoặc năm.
- **Tìm kiếm toàn workspace.** Bấm Ctrl+K, gõ có dấu hay không dấu đều được.
- **Thùng rác.** Việc, tài liệu, dự án và workspace khôi phục được trong 30 ngày.
- **Tài liệu trong từng dự án.** Tự lưu khi gõ. Hai người sửa cùng lúc thì người lưu sau được báo, không ghi đè.
- **Hộp thư.** Báo khi việc của bạn đổi trạng thái, được giao, có bình luận mới hoặc ai đó nhắc `@tên` bạn.
- **Workspace, thư mục, dự án.** Dự án chung hoặc riêng tư, icon tuỳ chỉnh cho workspace và thư mục.
- **Phân quyền hai lớp.** Vai trò trong workspace và vai trò riêng trong từng dự án.
- **Kết nối AI qua MCP.** Công cụ AI đọc, tạo và sửa việc với đúng quyền của người dùng, không có quyền xoá.
- **Nhập từ ClickUp.** Đồng bộ một chiều, chạy lại không tạo trùng.
- **Tiếng Việt và tiếng Anh.** Mỗi người chọn ngôn ngữ của mình, kể cả thư FoUp gửi. Máy chủ mặc định tiếng Việt; đặt `APP_LOCALE=en` để đổi.
- **Dùng được trên điện thoại.** Chọn giao diện sáng, tối hoặc theo máy.

<table>
  <tr>
    <td width="50%">
      <picture>
        <source media="(prefers-color-scheme: dark)" srcset="docs/images/board-dark.webp">
        <img src="docs/images/board-light.webp" alt="Bảng kéo thả với năm cột trạng thái">
      </picture>
    </td>
    <td width="50%">
      <picture>
        <source media="(prefers-color-scheme: dark)" srcset="docs/images/task-dark.webp">
        <img src="docs/images/task-light.webp" alt="Popup chi tiết việc với mô tả, việc con và cột bình luận">
      </picture>
    </td>
  </tr>
  <tr>
    <td align="center">Bảng kéo thả</td>
    <td align="center">Chi tiết việc</td>
  </tr>
</table>

## Cài đặt

### Bằng Docker

```sh
git clone https://github.com/maitrithanh/foup.git
cd foup
docker compose up -d --build
```

Mở <http://localhost:8000> và tạo tài khoản. Bản này có sẵn MySQL, lịch chạy nền và tự cập nhật bảng khi khởi động. Các giá trị đổi được, như `DOCKER_APP_URL`, `DOCKER_DB_PASSWORD`, `REGISTRATION_ENABLED` và `MAIL_`, nằm trong [compose.yaml](compose.yaml). Cập nhật bằng `git pull` rồi chạy lại lệnh cuối.

### Không dùng Docker

Cần có PHP 8.4.1+, Composer, Node.js 20.19+ hoặc 22.12+, và MySQL.

```sh
git clone https://github.com/maitrithanh/foup.git
cd foup
mysql -uroot -e 'create database foup character set utf8mb4'

composer setup          # cài gói, tạo .env, tạo bảng, build giao diện
php artisan serve
```

Mở <http://localhost:8000> và tạo tài khoản. FoUp mặc định dùng tài khoản MySQL `root` không mật khẩu. Nếu máy bạn khác, chạy `cp .env.example .env` và sửa các dòng `DB_` trước khi chạy `composer setup`.

### Dữ liệu demo

```sh
php artisan db:seed
```

Mật khẩu của mọi tài khoản demo là `password`. Chỉ dùng để thử, không nạp vào máy chủ thật.

| Email | Vai trò |
|---|---|
| `an@foup.test` | Chủ sở hữu, kiêm quản trị hệ thống |
| `binh@foup.test` | Quản trị |
| `chi@foup.test` | Thành viên |
| `dung@foup.test` | Khách |

### Cập nhật bản đã cài

```sh
git pull
composer install && npm install
php artisan migrate
php artisan storage:link
npm run build
```

### Trước khi chạy thật

- Đặt `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` đúng tên miền và dùng HTTPS.
- Chỉ dùng nội bộ thì đặt `REGISTRATION_ENABLED=false`: sau người đầu tiên, chỉ người được mời mới tạo được tài khoản.
- Đứng sau reverse proxy (nginx, Caddy, Traefik) thì đặt `TRUSTED_PROXIES` là địa chỉ của proxy, để FoUp nhận đúng HTTPS và IP người dùng. Chỉ dùng `*` khi không ai tới được FoUp mà không qua proxy.
- Chạy `php artisan optimize` sau mỗi lần cập nhật. Địa chỉ `/up` trả 200 khi app chạy, dùng để giám sát.
- Cấp quyền quản trị hệ thống: `php artisan user:admin email@congty.vn`.
- Điền các dòng `MAIL_` trong `.env` (Gmail, Resend hay SMTP bất kỳ) để gửi được lời mời, thư xác minh và liên kết đặt lại mật khẩu. Liên kết trong thư lấy theo `APP_URL`. Chưa cài email thì lấy liên kết đặt lại mật khẩu bằng `php artisan user:reset-link email@congty.vn`.
- Để `php artisan schedule:work` chạy, hoặc thêm cron `* * * * * php artisan schedule:run`: phần này dọn thùng rác mỗi ngày và đồng bộ ClickUp mỗi 5 phút.
- Tệp đính kèm tối đa 20 MB, nhưng PHP mặc định chỉ nhận 2 MB. Chép hai dòng đầu của [docker/php.ini](docker/php.ini) vào `php.ini` của bạn.
- Sao lưu cả database lẫn thư mục `storage/app`, và giữ kỹ `APP_KEY`: mã ClickUp được mã hoá bằng khoá này.

```sh
# Docker: hai lệnh này ra một bản sao lưu đủ để khôi phục
docker compose exec -T db sh -c 'mysqldump --single-transaction --no-tablespaces -ufoup -p"$MYSQL_PASSWORD" foup' > foup.sql
docker compose exec -T app tar -czf - -C /app storage/app > foup-storage.tar.gz
```

## Phân quyền

| Vai trò | Dự án chung | Dự án riêng tư | Quản lý thành viên, tạo dự án | Xoá, chuyển workspace |
|---|---|---|:---:|:---:|
| **Chủ sở hữu** | Toàn quyền | Toàn quyền | ✓ | ✓ |
| **Quản trị** | Toàn quyền | Toàn quyền | ✓ | |
| **Thành viên** | Làm việc | Khi được thêm | | |
| **Khách** | Xem, bình luận khi được thêm | Xem, bình luận khi được thêm | | |

Trong từng dự án, thành viên có thể được đặt làm Quản lý, Thành viên hoặc Người xem. Thành viên chỉ xoá được việc do mình tạo.

Quản trị hệ thống (`/admin`) khoá tài khoản và cấp quyền, nhưng không đọc được nội dung của workspace mà họ không tham gia.

## Kết nối AI (MCP)

1. Chủ sở hữu hoặc quản trị bật **Kết nối AI (MCP)** trong **Thành viên và cài đặt → Cài đặt chung**. Mục này mặc định tắt.
2. Mỗi người mở menu tài khoản, chọn **Kết nối AI**, tạo mã truy cập rồi chép đoạn cấu hình có sẵn.

Ví dụ với Claude Code:

```sh
claude mcp add --scope user --transport http foup http://localhost:8000/mcp \
  --header "Authorization: Bearer MÃ_TRUY_CẬP"
```

Mã có thể đặt chỉ đọc và có thời hạn. Thu hồi mã, khoá tài khoản hoặc tắt ở workspace đều có hiệu lực ngay. Chưa hỗ trợ OAuth, nên chưa thêm được vào claude.ai hay ChatGPT trên web.

## Đồng bộ ClickUp

Mở **Thành viên và cài đặt → ClickUp**, dán mã API cá nhân (`pk_…`), chọn danh sách rồi bấm đồng bộ. FoUp chỉ đọc từ ClickUp, không ghi ngược lại.

<details>
<summary>Những gì được nhập và cách xử lý khi chạy lại</summary>

<br>

- **Có nhập:** tên việc, mô tả, checklist, trạng thái, ưu tiên, ngày, người làm, việc con, bình luận, thẻ (thành nhãn) và tệp đính kèm tới 20 MB. Danh sách thành dự án, thư mục thành thư mục.
- **Chưa nhập:** trường tuỳ chỉnh, thời gian đã làm và ClickUp Docs.
- **Việc thay đổi bên ClickUp:** lấy theo ClickUp. Việc không đổi thì giữ nguyên sửa đổi trong FoUp.
- **Việc đã xoá trong FoUp:** không nhập lại. Việc xoá bên ClickUp vẫn còn trong FoUp.
- **Người làm:** ghép theo email. Ai chưa có tài khoản sẽ được giao việc ở lần đồng bộ sau khi tham gia workspace.

</details>

Muốn tự đồng bộ mỗi 5 phút, để `php artisan schedule:work` chạy.

## Phát triển

```sh
composer dev                                                      # máy chủ và Vite
mysql -uroot -e 'create database foup_test character set utf8mb4' # một lần, cho test
php artisan test
vendor/bin/pint                                                   # định dạng mã PHP
```

| Thư mục | Nội dung |
|---|---|
| `app/Policies`, `Project::roleOf()` | Quy tắc phân quyền |
| `Project::updateTask()` | Mọi thay đổi của việc đi qua đây, từ web lẫn AI |
| `app/Mcp/Tools` | Công cụ dành cho AI |
| `app/Support/RichText.php` | Lọc HTML của mô tả và tài liệu trước khi lưu |
| `resources/js/Pages`, `resources/js/Components` | Giao diện Vue |
| `lang/en.json` | Bản tiếng Anh, khoá là câu tiếng Việt; dùng chung cho PHP và Vue |
| `resources/css/app.css` | Màu và kiểu chung; màu chính là `--color-primary` |

## Đóng góp

Mọi đóng góp đều được hoan nghênh. Xem [CONTRIBUTING.md](CONTRIBUTING.md) để biết cách chạy trên máy và quy ước của dự án. Thay đổi giữa các bản nằm trong [CHANGELOG.md](CHANGELOG.md).

Tìm thấy lỗ hổng bảo mật? Hãy báo riêng theo [SECURITY.md](SECURITY.md), đừng mở issue công khai.

## Giấy phép

Phát hành theo [giấy phép MIT](LICENSE): bạn được tự do dùng, sửa và phân phối, kể cả cho mục đích thương mại, miễn là giữ lại thông báo bản quyền.

FoUp được xây trên [Laravel](https://laravel.com), [Inertia](https://inertiajs.com), [Vue](https://vuejs.org), [Tailwind CSS](https://tailwindcss.com), [Reka UI](https://reka-ui.com), [Tiptap](https://tiptap.dev), [Sonner](https://vue-sonner.vercel.app), [Lucide](https://lucide.dev) và [Iconsax](https://iconsax.io). Cách tổ chức công việc lấy cảm hứng từ [Plane](https://plane.so) và [ClickUp](https://clickup.com); FoUp không liên kết với hai sản phẩm này.
