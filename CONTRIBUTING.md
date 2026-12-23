# Đóng góp cho FoUp

Cảm ơn bạn đã muốn giúp. Issue và pull request viết bằng tiếng Việt hay tiếng Anh đều được. *(Issues and pull requests in English are welcome.)*

## Trước khi viết mã

- **Sửa lỗi nhỏ, lỗi chính tả:** gửi pull request luôn.
- **Tính năng mới hoặc thay đổi lớn:** mở issue trước. FoUp cố ý tối giản, nên có thể một ý tưởng hay vẫn không hợp.
- **Lỗ hổng bảo mật:** làm theo [SECURITY.md](SECURITY.md).

## Chạy trên máy

Cài đặt theo [README](README.md#không-dùng-docker), rồi:

```sh
php artisan db:seed                                               # dữ liệu demo
mysql -uroot -e 'create database foup_test character set utf8mb4' # một lần, cho test
composer dev                                                      # máy chủ và Vite, tự nạp lại
```

Test xoá và tạo lại các bảng của `foup_test`, không đụng tới `foup`.

## Trước khi gửi

```sh
php artisan test
vendor/bin/pint
npm run build
```

GitHub chạy lại các bước này, và thử build cả ảnh Docker.

## Quy ước

- **Phân quyền ở server.** Ẩn nút trên giao diện là chưa đủ. Kiểm tra bằng `Gate::authorize` và thêm test cho cả người không có quyền. Người ngoài nhận 404, không phải 403, để không lộ workspace nào đang tồn tại.
- **Mọi thay đổi của việc đi qua `Project::updateTask()`,** để lịch sử và hộp thư luôn đúng, dù sửa từ web hay từ AI.
- **HTML do người dùng nhập đi qua `App\Support\RichText`** trước khi lưu.
- **Giao diện dùng lại cái đã có:** `SettingSection` cho cài đặt, `.list-head` và `.list-row` cho danh sách, `.btn`, `.field`, `.badge` trong `app.css`. Không dùng bóng đổ, hạn chế hiệu ứng.
- **Mỗi thao tác có một thông báo** nói rõ vừa làm gì, và mỗi ô nhập có placeholder.
- **Chữ hiện cho người dùng viết bằng tiếng Việt trong `$t()`, `tr()` (Vue) hoặc `__()` (PHP),** rồi thêm bản tiếng Anh vào `lang/en.json`. Trong Vue, câu có số nhiều viết `:count task|:count tasks`. Phía PHP đừng dùng `trans_choice()`: nó trả về tiếng Anh cả khi đang dùng tiếng Việt. Thiếu bản dịch thì test báo lỗi.
- **Migration chỉ thêm:** đừng sửa file đã phát hành.
- **Thư viện mới** cần có lý do rõ ràng trong pull request.
- Commit viết ngắn, ở thể mệnh lệnh. Thay đổi người dùng nhận ra thì ghi vào [CHANGELOG.md](CHANGELOG.md).

Khi gửi đóng góp, bạn đồng ý phát hành nó theo [giấy phép MIT](LICENSE) và tuân theo [quy tắc ứng xử](CODE_OF_CONDUCT.md).
