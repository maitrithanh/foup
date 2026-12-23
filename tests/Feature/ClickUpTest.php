<?php

namespace Tests\Feature;

use App\Jobs\SyncClickUp;
use App\Models\ClickUpConnection;
use App\Models\Comment;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Sleep;
use Inertia\Testing\AssertableInertia as Page;
use Tests\TestCase;

class ClickUpTest extends TestCase
{
    use RefreshDatabase;

    private Workspace $w;

    private User $owner;

    private User $member;

    /** @var array<string, array> việc giả bên ClickUp */
    private array $tasks = [];

    private array $comments = [];

    /** @var array<string, array> nhãn và tệp, chỉ có khi hỏi từng việc */
    private array $details = [];

    private int $limited = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Sleep::fake();
        Queue::fake();
        $this->w = Workspace::create(['name' => 'Acme', 'slug' => 'acme']);
        $this->owner = User::factory()->create(['email' => 'owner@x.vn']);
        $this->member = User::factory()->create(['email' => 'member@x.vn']);
        $this->w->members()->attach([$this->owner->id => ['role' => 'owner'], $this->member->id => ['role' => 'member']]);

        // 4 giờ sáng 5/1/2027 giờ Việt Nam, tức vẫn là 4/1 theo UTC.
        $due = (string) (strtotime('2027-01-05 04:00:00 +0700') * 1000);
        $this->tasks = [
            'c' => $this->task('c', ['name' => 'Cháu', 'parent' => 'b', 'top_level_parent' => 'a', 'date_created' => '1690000000000']),
            'b' => $this->task('b', ['name' => 'Con', 'parent' => 'a', 'top_level_parent' => 'a', 'status' => ['status' => 'complete', 'type' => 'closed']]),
            'a' => $this->task('a', [
                'name' => 'Gốc', 'date_created' => '1700000000000', 'due_date' => $due, 'priority' => ['priority' => 'normal'],
                'status' => ['status' => 'đang review', 'type' => 'custom'], 'markdown_description' => "# Hi\n\n**đậm** <script>x</script>",
                'checklists' => [['name' => 'Bước', 'items' => [['name' => 'một', 'resolved' => true], ['name' => 'hai', 'resolved' => false]]]],
                'assignees' => [['username' => 'Mem', 'email' => 'Member@x.vn'], ['username' => 'Lạ', 'email' => 'la@x.vn']],
            ]),
        ];
        $this->comments = ['a' => [
            ['id' => '2', 'comment_text' => 'sau', 'date' => '1700000002000', 'user' => ['username' => 'Lạ', 'email' => 'la@x.vn'], 'reply_count' => 0],
            ['id' => '1', 'comment_text' => 'trước', 'date' => '1700000001000', 'user' => ['username' => 'Mem', 'email' => 'member@x.vn'], 'reply_count' => '1'],
        ]];
        Http::preventStrayRequests();
        Http::fake(fn (Request $r) => $this->respond($r));
    }

    private function task(string $id, array $data): array
    {
        return [...['id' => $id, 'name' => $id, 'date_created' => '1700000005000', 'date_updated' => '1700000010000', 'status' => ['status' => 'to do', 'type' => 'open'],
            'priority' => null, 'parent' => null, 'top_level_parent' => null, 'assignees' => [], 'checklists' => [], 'markdown_description' => ''], ...$data];
    }

    private function respond(Request $r)
    {
        $this->assertSame('GET', $r->method(), 'không được ghi vào ClickUp');
        if (str_ends_with((string) parse_url($r->url(), PHP_URL_HOST), '.clickup-attachments.com')) {
            $this->assertSame([], $r->header('Authorization'), 'không gửi mã API tới máy chủ tệp');

            return str_contains($r->url(), 'hong') ? Http::response('', 404) : Http::response('nội dung tệp');
        }
        if ($r->header('Authorization')[0] !== 'pk_good') {
            return Http::response(['err' => 'Token invalid'], 401);
        }
        if ($this->limited-- > 0) {
            return Http::response([], 429, ['X-RateLimit-Reset' => (string) (time() + 20)]);
        }
        $path = str_replace('/api/v2/', '', parse_url($r->url(), PHP_URL_PATH));
        parse_str(parse_url($r->url(), PHP_URL_QUERY) ?? '', $q);

        return Http::response(match (true) {
            $path === 'user' => ['user' => ['timezone' => 'Asia/Ho_Chi_Minh']],
            $path === 'team' => ['teams' => [['id' => '9', 'name' => 'Team']]],
            $path === 'team/9/space' => ['spaces' => [['id' => '1', 'name' => 'Space', 'private' => false], ['id' => '2', 'name' => 'Kín', 'private' => true]]],
            $path === 'space/1/folder' => ['folders' => [['id' => '7', 'name' => 'Marketing', 'lists' => [['id' => '77', 'name' => 'Chiến dịch Tết', 'task_count' => 3]]]]],
            $path === 'space/2/list' => ['lists' => [['id' => '88', 'name' => 'Lương', 'task_count' => 0]]],
            $path === 'list/77/task' => [
                // Mỗi trang một việc để kiểm tra phân trang.
                'tasks' => array_slice($all = array_values(array_filter($this->tasks, fn ($t) => (int) $t['date_updated'] > (int) ($q['date_updated_gt'] ?? 0))), (int) $q['page'], 1),
                'last_page' => (int) $q['page'] >= count($all) - 1,
            ],
            preg_match('~^task/(\w+)/comment$~', $path, $m) === 1 => ['comments' => $this->comments[$m[1]] ?? []],
            $path === 'comment/1/reply' => ['comments' => [['id' => '3', 'comment_text' => 'trả lời', 'date' => '1700000001500', 'user' => ['username' => 'Own', 'email' => 'owner@x.vn']]]],
            preg_match('~^task/(\w+)$~', $path, $m) === 1 => $this->details[$m[1]] ?? [],
            default => ['spaces' => [], 'folders' => [], 'lists' => [], 'tasks' => [], 'last_page' => true],
        });
    }

    private function sync(array $lists = ['77'], bool $private = false): ClickUpConnection
    {
        $this->actingAs($this->owner);
        if (! $this->w->refresh()->clickup?->token) {
            $this->post('/w/acme/clickup', ['token' => 'pk_good'])->assertSessionHasNoErrors();
        }
        $this->post('/w/acme/clickup/sync', ['lists' => $lists, 'is_private' => $private])->assertSessionHasNoErrors();
        $connection = $this->w->refresh()->clickup;
        (new SyncClickUp($connection->id))->handle();

        return $connection->refresh();
    }

    public function test_only_managers_connect_and_bad_tokens_are_rejected(): void
    {
        $this->actingAs($this->member)->get('/w/acme/clickup')->assertForbidden();
        $this->actingAs($this->member)->post('/w/acme/clickup', ['token' => 'pk_good'])->assertForbidden();
        $this->actingAs($this->owner)->post('/w/acme/clickup', ['token' => 'pk_bad'])->assertSessionHasErrors('token');
        $this->actingAs($this->owner)->post('/w/acme/clickup', ['token' => 'abc'])->assertSessionHasErrors('token');
        $this->assertDatabaseCount('clickup_connections', 0);

        $this->post('/w/acme/clickup', ['token' => 'pk_good'])->assertSessionHasNoErrors();
        $this->assertStringNotContainsString('pk_good', DB::table('clickup_connections')->value('token'), 'mã phải được mã hoá');
        $this->assertStringNotContainsString('pk_good', $this->get('/w/acme/clickup')->assertOk()->getContent());
        $this->post('/w/acme/clickup/sync', ['lists' => ['77'], 'is_private' => false])->assertSessionHasNoErrors();
        Queue::assertPushed(SyncClickUp::class, 1);
        $this->post('/w/acme/clickup/sync', ['lists' => ['77'], 'is_private' => false])->assertStatus(409);
    }

    public function test_import_maps_everything(): void
    {
        $this->limited = 2;
        $this->actingAs($this->owner);
        $connection = ClickUpConnection::create(['workspace_id' => $this->w->id, 'user_id' => $this->owner->id, 'token' => 'pk_good',
            'teams' => [['id' => '9', 'name' => 'Team']], 'team_id' => '9', 'timezone' => 'Asia/Ho_Chi_Minh']);
        $seen = [];
        ClickUpConnection::updated(function ($c) use (&$seen) {
            $seen[] = $c->step * 1000 + $c->percent;
        });
        $connection = $this->sync();
        $this->assertSame(['idle', null], [$connection->status, $connection->message]);
        $sorted = $seen;
        sort($sorted);
        $this->assertSame($sorted, $seen, 'tiến độ không bao giờ lùi');
        $this->assertSame([1, 2, 3], array_values(array_unique(array_map(fn ($n) => intdiv($n, 1000), $seen))));

        $project = $this->w->projects()->sole();
        $this->assertSame(['Chiến dịch Tết', 'CDT', 'Marketing'], [$project->name, $project->key, $this->w->folders()->find($project->folder_id)->name]);
        $a = Task::firstWhere('title', 'Gốc');
        $this->assertSame(['in_progress', 'medium', '2027-01-05'], [$a->status, $a->priority, $a->due_date->toDateString()]);
        $this->assertSame('2023-11-14', $a->created_at->toDateString());
        $this->assertStringContainsString('<strong>đậm</strong>', $a->description);
        $this->assertStringContainsString('☑ một', $a->description);
        $this->assertStringNotContainsString('script', $a->description);
        $this->assertSame([$this->member->id], $a->assignees()->pluck('users.id')->all());
        // Việc cháu lên làm con của việc gốc.
        $this->assertSame([$a->id, $a->id], [Task::firstWhere('title', 'Con')->parent_id, Task::firstWhere('title', 'Cháu')->parent_id]);
        $this->assertSame('done', Task::firstWhere('title', 'Con')->status);
        $this->assertSame([['trước', $this->member->id, null], ['trả lời', $this->owner->id, null], ['sau', null, 'Lạ']],
            Comment::orderBy('created_at')->get()->map(fn ($c) => [$c->body, $c->user_id, $c->author_name])->all());

        $this->get('/w/acme/clickup')->assertInertia(fn (Page $p) => $p->component('ClickUp', false)
            ->where('unmatched.0.email', 'la@x.vn')->where('imported.0.tasks_count', 3)->missing('lists'));
        $this->get("/w/acme/p/CDT/{$a->number}")->assertInertia(fn (Page $p) => $p->where('task.clickup_url', 'https://app.clickup.com/t/a'));
    }

    public function test_resync_adds_no_duplicates_and_respects_local_changes(): void
    {
        $this->sync();
        Task::firstWhere('title', 'Con')->update(['title' => 'Sửa ở FoUp']);
        Task::firstWhere('title', 'Cháu')->delete();
        $this->tasks['a']['name'] = 'Gốc mới';
        $this->tasks['a']['date_updated'] = '1700000020000';
        $this->tasks['c']['date_updated'] = '1700000020000';
        array_unshift($this->comments['a'], ['id' => '9', 'comment_text' => 'mới', 'date' => '1700000003000', 'user' => null, 'reply_count' => 0]);
        $new = User::factory()->create(['email' => 'la@x.vn']);
        $this->w->members()->attach($new, ['role' => 'member']);

        // Ngắt rồi kết nối lại cũng không nhập trùng.
        $this->actingAs($this->owner)->delete('/w/acme/clickup');
        $this->sync();
        $this->assertEqualsCanonicalizing(['Gốc mới', 'Sửa ở FoUp'], Task::pluck('title')->all());
        $this->assertSame(4, Comment::count());
        $this->assertSame(2, Task::firstWhere('title', 'Gốc mới')->assignees()->count(), 'người mới tham gia được giao việc của họ');

        // Xoá dự án thì lịch chạy không tạo lại, chọn lại mới nhập.
        Project::sole()->delete();
        (new SyncClickUp($this->w->clickup->id))->handle();
        $this->assertSame(0, Project::count());
        $this->sync();
        $this->assertSame(3, Project::sole()->tasks()->count());
    }

    public function test_tags_and_files_come_once_and_only_from_clickup(): void
    {
        Storage::fake('local');
        $file = fn (string $id, string $url, int $size = 20) => ['id' => $id, 'title' => "{$id}.txt", 'url' => $url, 'size' => $size];
        $this->details['a'] = ['tags' => [['name' => 'gấp']], 'attachments' => [
            $file('tot', 'https://t9.p.clickup-attachments.com/tot.txt'),
            $file('hong', 'https://t9.p.clickup-attachments.com/hong.txt'),
            $file('lon', 'https://t9.p.clickup-attachments.com/lon.txt', 999999999),
            $file('la', 'https://clickup-attachments.com.ke-xau.vn/x'),
            $file('noibo', 'http://169.254.169.254/x'),
        ]];
        $this->sync();
        $task = Task::firstWhere('title', 'Gốc');
        $this->assertSame(['tot.txt'], $task->files()->pluck('name')->all());
        $this->assertSame('nội dung tệp', Storage::disk('local')->get($task->files()->sole()->path));
        $this->assertSame(['gấp'], $task->labels()->pluck('name')->all());

        $this->tasks['a']['date_updated'] = '1700000090000';
        $task->labels()->attach($this->w->labels()->create(['name' => 'ở FoUp', 'color' => 1]));
        $this->sync();
        $this->assertSame(1, $task->files()->count());
        $this->assertSame(2, $task->labels()->count());
        $this->assertSame('idle', $this->w->clickup()->first()->status);
    }

    public function test_private_space_stays_private_and_disconnect_stops_sync(): void
    {
        $this->sync(['77', '88', '999']);
        $this->assertSame(['Chiến dịch Tết' => false, 'Lương' => true], Project::pluck('is_private', 'name')->all());
        $this->assertSame(['Chiến dịch Tết'], $this->w->projectsVisibleTo($this->member)->pluck('name')->all());

        $connection = $this->w->refresh()->clickup;
        $this->w->members()->updateExistingPivot($this->owner->id, ['role' => 'member']);
        $this->assertFalse(ClickUpConnection::find($connection->id)->startSync(), 'mất quyền quản trị thì mã không được dùng tiếp');
        $connection->update(['token' => null]);
        Http::fake(fn () => $this->fail('không được gọi API sau khi ngắt'));
        (new SyncClickUp($connection->id))->handle();
    }

    public function test_expired_token_is_reported(): void
    {
        $connection = $this->sync();
        $connection->update(['token' => 'pk_expired']);
        (new SyncClickUp($connection->id))->handle();
        $this->assertSame('failed', $connection->refresh()->status);
        $this->assertStringContainsString('ClickUp không nhận mã này', $connection->message);
    }
}
