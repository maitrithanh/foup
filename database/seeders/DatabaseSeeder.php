<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Workspace;
use Illuminate\Database\Seeder;
use RuntimeException;

/** Dữ liệu demo, mọi tài khoản dùng mật khẩu "password". */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('Dữ liệu demo dùng mật khẩu công khai, không nạp vào production.');
        }

        [$an, $binh, $chi, $dung] = array_map(
            fn ($u) => User::factory()->create(['name' => $u[0], 'email' => "{$u[1]}@foup.test"]),
            [['Nguyễn An', 'an'], ['Trần Bình', 'binh'], ['Lê Chi', 'chi'], ['Phạm Dung', 'dung']],
        );
        $an->forceFill(['is_admin' => true])->save();

        $w = Workspace::create(['name' => 'Xưởng FoUp', 'slug' => 'xuong-foup']);
        $w->members()->attach([
            $an->id => ['role' => 'owner'], $binh->id => ['role' => 'admin'],
            $chi->id => ['role' => 'member'], $dung->id => ['role' => 'guest'],
        ]);

        $web = $w->projects()->create(['name' => 'Trang bán hàng', 'key' => 'WEB']);
        $web->members()->attach($dung, ['role' => 'viewer']);
        $hr = $w->projects()->create(['name' => 'Tuyển dụng', 'key' => 'HR', 'is_private' => true]);

        $day = fn (int $n) => now()->addDays($n)->toDateString();
        $rows = [
            ['Chốt bố cục trang chủ', 'done', 'high', [$an, $binh, $chi], -6],
            ['Kết nối cổng thanh toán', 'in_progress', 'urgent', [$chi, $an], -1],
            ['Viết nội dung trang giới thiệu', 'in_progress', 'medium', [$an], 0],
            ['Tối ưu ảnh sản phẩm trên di động', 'todo', 'medium', [$chi], 3],
            ['Kiểm tra giỏ hàng khi mất mạng', 'todo', 'high', [$an], 5],
            ['Thiết lập email xác nhận đơn', 'todo', 'low', [], null],
            ['Thêm bộ lọc theo kích cỡ', 'backlog', 'none', [], null],
            ['Khảo sát 10 khách hàng đầu tiên', 'done', 'medium', [$binh], -10],
            ['Tích hợp chat trực tuyến', 'cancelled', 'low', [], null],
        ];
        foreach ($rows as [$title, $status, $priority, $who, $due]) {
            $tasks[] = $web->addTask($an, [
                'title' => $title, 'status' => $status, 'priority' => $priority,
                'assignee_ids' => array_column($who, 'id'), 'due_date' => $due === null ? null : $day($due),
            ]);
        }
        $tasks[1]->update(['description' => '<p>Khách cần trả được bằng:</p><ul><li><p>Thẻ nội địa</p></li><li><p>Chuyển khoản <strong>QR</strong></p></li></ul><p>Cần tài khoản thử nghiệm từ ngân hàng trước khi bắt đầu.</p>']);
        $web->addTask($an, ['title' => 'Xin tài khoản thử nghiệm', 'status' => 'done', 'parent_id' => $tasks[1]->id]);
        $web->addTask($an, ['title' => 'Xử lý hoàn tiền', 'parent_id' => $tasks[1]->id]);
        $tasks[1]->comments()->make(['body' => 'Ngân hàng đã gửi khoá thử nghiệm sáng nay.'])->user()->associate($chi)->save();

        $folder = $w->folders()->create(['name' => 'Kinh doanh']);
        $web->update(['folder_id' => $folder->id]);
        $web->documents()->create([
            'title' => 'Hướng dẫn đăng sản phẩm',
            'content' => '<p>Dành cho người mới phụ trách nội dung cửa hàng.</p><h2>Chuẩn bị</h2><ul><li><p>Ảnh vuông, nền sáng, tối thiểu 1200 px</p></li><li><p>Bảng giá đã được duyệt</p></li></ul><h2>Các bước</h2><ol><li><p>Tạo sản phẩm ở trạng thái <strong>nháp</strong></p></li><li><p>Nhờ một người khác đọc lại</p></li><li><p>Xuất bản</p></li></ol><blockquote><p>Không đổi giá trực tiếp trên sản phẩm đang bán.</p></blockquote>',
        ]);

        $hr->addTask($binh, ['title' => 'Phỏng vấn vòng hai lập trình viên', 'assignee_ids' => [$an->id, $binh->id], 'due_date' => $day(1)]);
    }
}
