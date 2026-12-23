<?php

namespace Tests\Feature;

use App\Models\InboxItem;
use App\Models\Project;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Page;
use Tests\TestCase;

class PermissionTest extends TestCase
{
    use RefreshDatabase;

    private Workspace $w;

    private Project $open;

    private Project $private;

    /** @var array<string, User> */
    private array $u = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->w = Workspace::create(['name' => 'Acme', 'slug' => 'acme']);
        foreach (['owner', 'admin', 'member', 'guest'] as $role) {
            $this->u[$role] = User::factory()->create();
            $this->w->members()->attach($this->u[$role], ['role' => $role]);
        }
        $this->u['outsider'] = User::factory()->create();
        $this->open = $this->w->projects()->create(['name' => 'Open', 'key' => 'OPEN']);
        $this->private = $this->w->projects()->create(['name' => 'Private', 'key' => 'PRIV', 'is_private' => true]);
    }

    public function test_project_visibility_matrix_matches_sidebar(): void
    {
        $expected = [
            'owner' => ['Open', 'Private'], 'admin' => ['Open', 'Private'],
            'member' => ['Open'], 'guest' => [], 'outsider' => [],
        ];
        foreach ($expected as $role => $names) {
            $this->assertSame($names, $this->w->projectsVisibleTo($this->u[$role])->pluck('name')->all(), $role);
            foreach ([$this->open, $this->private] as $p) {
                $this->actingAs($this->u[$role])->get("/w/acme/p/{$p->key}")
                    ->assertStatus(in_array($p->name, $names) ? 200 : 404);
            }
        }
    }

    public function test_outsider_gets_404_without_workspace_data(): void
    {
        $this->actingAs($this->u['outsider'])->get('/w/acme')->assertNotFound()
            ->assertInertia(fn (Page $p) => $p->component('Error', false)->where('workspace', null));
        $this->actingAs($this->u['outsider'])->post('/w/acme/p/OPEN/tasks', ['title' => 'x'])->assertNotFound();
    }

    public function test_guest_reads_and_comments_but_cannot_edit(): void
    {
        $task = $this->open->addTask($this->u['owner'], ['title' => 'T']);
        // Dù được gán nhầm 'admin' trong DB, khách vẫn chỉ là người xem.
        $this->open->members()->attach($this->u['guest'], ['role' => 'admin']);
        $this->actingAs($this->u['guest']);

        $this->get('/w/acme/p/OPEN/1')->assertOk();
        $this->post('/w/acme/p/OPEN/1/comments', ['body' => 'Hi'])->assertRedirect();
        $this->patch('/w/acme/p/OPEN/1', ['title' => 'Hacked'])->assertForbidden();
        $this->post('/w/acme/p/OPEN/tasks', ['title' => 'x'])->assertForbidden();
        $this->get('/w/acme/p/OPEN/settings')->assertForbidden();
        $this->assertSame('T', $task->fresh()->title);
    }

    public function test_member_edits_tasks_but_deletes_only_own(): void
    {
        $this->open->addTask($this->u['owner'], ['title' => 'Theirs']);
        $this->actingAs($this->u['member']);
        $this->patch('/w/acme/p/OPEN/1', ['status' => 'done'])->assertRedirect();
        $this->delete('/w/acme/p/OPEN/1')->assertForbidden();
        $this->post('/w/acme/p/OPEN/tasks', ['title' => 'Mine'])->assertRedirect();
        $this->post('/w/acme/p/OPEN/tasks', ['title' => 'Sub', 'parent_id' => $this->open->tasks()->where('number', 2)->value('id')])->assertRedirect();
        $this->assertSame('Mine', $this->open->tasks()->where('number', 3)->sole()->parent->title);
        // Xoá việc cha kéo theo việc con.
        $this->delete('/w/acme/p/OPEN/2')->assertRedirect();
        $this->assertSame(1, $this->open->tasks()->count());
        $this->post('/w/acme/projects', ['name' => 'N', 'key' => 'NEW'])->assertForbidden();
        $this->post('/w/acme/invitations', ['email' => 'a@b.co', 'role' => 'admin'])->assertForbidden();
        $this->patch("/w/acme/members/{$this->u['member']->id}", ['role' => 'admin'])->assertForbidden();
    }

    public function test_tasks_cannot_be_reached_through_another_project_or_workspace(): void
    {
        $other = Workspace::create(['name' => 'Other', 'slug' => 'other']);
        $other->members()->attach($this->u['outsider'], ['role' => 'owner']);
        $foreign = $this->private->addTask($this->u['owner'], ['title' => 'Secret']);
        $this->actingAs($this->u['outsider'])->get('/w/other/p/PRIV/1')->assertNotFound();
        $this->actingAs($this->u['member'])->post('/w/acme/p/OPEN/tasks', ['title' => 'x', 'parent_id' => $foreign->id])
            ->assertSessionHasErrors('parent_id');
        $task = $this->open->addTask($this->u['owner'], ['title' => 'A']);
        $this->patch('/w/acme/p/OPEN/1', ['assignee_ids' => [$this->u['member']->id, $this->u['guest']->id]])->assertSessionHasErrors('assignee_ids.1');
        $this->patch('/w/acme/p/OPEN/1', ['start_date' => '2026-02-02', 'due_date' => '2026-02-01'])->assertSessionHasErrors('due_date');
        $this->assertSame(0, $task->assignees()->count());
    }

    public function test_workspace_always_has_exactly_one_owner(): void
    {
        $url = fn (string $r) => "/w/acme/members/{$this->u[$r]->id}";
        $this->actingAs($this->u['admin']);
        $this->patch($url('owner'), ['role' => 'member'])->assertForbidden();
        $this->delete($url('owner'))->assertForbidden();
        $this->patch($url('member'), ['role' => 'owner'])->assertForbidden();
        $this->delete('/w/acme', ['confirm' => 'Acme'])->assertForbidden();

        $this->actingAs($this->u['owner']);
        $this->delete($url('owner'))->assertForbidden();
        $this->patch($url('admin'), ['role' => 'owner'])->assertRedirect();
        $this->assertSame([$this->u['admin']->id], $this->w->members()->wherePivot('role', 'owner')->pluck('users.id')->all());
    }

    public function test_task_can_have_many_assignees(): void
    {
        $this->open->members()->attach($this->u['member'], ['role' => 'member']);
        $task = $this->open->addTask($this->u['owner'], ['title' => 'T']);
        [$owner, $admin, $member] = [$this->u['owner']->id, $this->u['admin']->id, $this->u['member']->id];
        $ids = fn () => $task->assignees()->pluck('users.id')->sort()->values()->all();
        $save = fn (array $list) => $this->patch('/w/acme/p/OPEN/1', ['assignee_ids' => $list]);

        $this->actingAs($this->u['owner']);
        $save([$admin, $member])->assertSessionHasNoErrors();
        $this->assertSame([$admin, $member], $ids());
        $this->patch('/w/acme/p/OPEN/1', ['title' => 'Đổi tên']);
        $this->assertSame([$admin, $member], $ids());
        $this->actingAs($this->u['member'])->get('/w/acme')->assertInertia(fn (Page $p) => $p->has('tasks', 1));

        // Hạ xuống người xem: được giữ lại, nhưng đã bỏ thì không giao lại được.
        $this->open->members()->updateExistingPivot($member, ['role' => 'viewer']);
        $this->actingAs($this->u['owner']);
        $save([$owner, $admin, $member])->assertSessionHasNoErrors();
        $save([$admin])->assertSessionHasNoErrors();
        $save([$admin, $member])->assertSessionHasErrors('assignee_ids.1');
        $save([])->assertSessionHasNoErrors();
        $this->assertSame([], $ids());
    }

    public function test_task_is_created_with_details_or_not_at_all(): void
    {
        $this->actingAs($this->u['owner']);
        $before = $this->open->tasks()->count();
        $data = ['title' => 'Đủ thông tin', 'status' => 'todo', 'priority' => 'high', 'description' => '<p>Mô tả</p><script>x</script>', 'due_date' => '2026-12-30', 'start_date' => null];
        $this->post('/w/acme/p/OPEN/tasks', [...$data, 'assignee_ids' => [$this->u['outsider']->id]])->assertSessionHasErrors('assignee_ids.0');
        $this->assertSame($before, $this->open->tasks()->count());

        $this->post('/w/acme/p/OPEN/tasks', [...$data, 'assignee_ids' => [$this->u['member']->id]])->assertSessionHasNoErrors();
        $task = $this->open->tasks()->where('title', 'Đủ thông tin')->sole();
        $this->assertSame(['high', '<p>Mô tả</p>', '2026-12-30'], [$task->priority, $task->description, $task->due_date->toDateString()]);
        $this->assertSame([$this->u['member']->id], $task->assignees()->pluck('users.id')->all());
        // Lưu kèm close thì về danh sách.
        $this->patch("/w/acme/p/OPEN/{$task->number}", ['title' => 'Mới', 'close' => true])->assertRedirect('/w/acme/p/OPEN');
    }

    public function test_removed_member_loses_access_and_assignments(): void
    {
        $this->private->members()->attach($this->u['member'], ['role' => 'member']);
        $task = $this->private->addTask($this->u['owner'], ['title' => 'T', 'assignee_ids' => [$this->u['member']->id, $this->u['admin']->id]]);
        $this->actingAs($this->u['admin'])->delete("/w/acme/members/{$this->u['member']->id}")->assertRedirect();
        $this->assertSame([$this->u['admin']->id], $task->assignees()->pluck('users.id')->all());
        $this->assertSame(0, $this->private->members()->count());
        $this->actingAs($this->u['member'])->get('/w/acme')->assertNotFound();
    }

    public function test_invitation_only_works_for_the_invited_email(): void
    {
        $this->actingAs($this->u['admin'])->post('/w/acme/invitations', ['email' => $this->u['outsider']->email, 'role' => 'member']);
        $invite = $this->w->invitations()->sole();
        $stranger = User::factory()->create();
        $this->actingAs($stranger)->post("/invites/{$invite->token}")->assertForbidden();
        $this->actingAs($this->u['outsider'])->post("/invites/{$invite->token}")->assertRedirect('/w/acme');
        $this->assertSame('member', $this->w->members()->whereKey($this->u['outsider']->id)->sole()->pivot->role);
        $this->post("/invites/{$invite->token}")->assertNotFound();
    }

    public function test_workspace_icon_accepts_drawings_and_safe_images_from_managers_only(): void
    {
        Storage::fake('public');
        $this->actingAs($this->u['member'])->post('/w/acme/icon', ['drawing' => 2])->assertForbidden();

        $this->actingAs($this->u['admin'])->post('/w/acme/icon', ['drawing' => 17])->assertSessionHasErrors('drawing');
        $svg = UploadedFile::fake()->createWithContent('x.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');
        $this->post('/w/acme/icon', ['file' => $svg])->assertSessionHasErrors('file');

        $this->post('/w/acme/icon', ['file' => UploadedFile::fake()->image('a.png', 64, 64)])->assertSessionHasNoErrors();
        $path = $this->w->fresh()->icon;
        Storage::disk('public')->assertExists($path);

        // Đổi sang hình có sẵn thì ảnh cũ được dọn.
        $this->post('/w/acme/icon', ['drawing' => 3])->assertSessionHasNoErrors();
        $this->assertSame('3', $this->w->fresh()->icon);
        Storage::disk('public')->assertMissing($path);
    }

    public function test_avatar_can_be_a_drawing_or_a_safe_upload(): void
    {
        Storage::fake('public');
        $user = $this->u['member'];
        $this->actingAs($user)->post('/account/avatar', ['drawing' => 5])->assertSessionHasNoErrors();
        $this->assertSame('5', $user->fresh()->avatar);
        $svg = UploadedFile::fake()->createWithContent('x.svg', '<svg xmlns="http://www.w3.org/2000/svg"/>');
        $this->post('/account/avatar', ['file' => $svg])->assertSessionHasErrors('file');

        $upload = function () use ($user) {
            $this->post('/account/avatar', ['file' => UploadedFile::fake()->image('a.png', 64, 64)])->assertSessionHasNoErrors();

            return $user->fresh()->avatar;
        };
        [$first, $second] = [$upload(), $upload()];
        Storage::disk('public')->assertMissing($first)->assertExists($second);
        // Sửa hồ sơ không nhận đường dẫn ảnh từ người dùng.
        $this->put('/account', ['name' => 'Đổi', 'email' => $user->email, 'avatar' => 'folders/khac.png'])->assertSessionHasNoErrors();
        $this->assertSame($second, $user->fresh()->avatar);
        $user->fresh()->delete();
        Storage::disk('public')->assertMissing($second);
    }

    public function test_inbox_tells_the_right_people_and_hides_lost_projects(): void
    {
        ['owner' => $owner, 'admin' => $admin, 'member' => $member] = $this->u;
        $task = $this->private->addTask($owner, ['title' => 'Bí mật']);
        $url = "/w/acme/p/PRIV/{$task->number}";
        $this->private->members()->attach($member, ['role' => 'member']);
        $types = fn (User $u) => InboxItem::summary($u->fresh())['items']->pluck('type')->all();

        $this->actingAs($admin)->patch($url, ['assignee_ids' => [$member->id, $admin->id], 'status' => 'in_progress']);
        $this->assertSame(['assigned'], $types($member));
        $this->assertSame(['status'], $types($owner));
        $this->assertSame([], $types($admin));

        // Đổi tiếp khi chưa đọc: chỉ còn trạng thái mới nhất. Sửa tên không báo ai.
        $this->patch($url, ['status' => 'done']);
        $this->patch($url, ['title' => 'Bí mật 2']);
        $this->assertSame(['done'], InboxItem::summary($owner->fresh())['items']->pluck('status')->all());

        $this->actingAs($member)->post("{$url}/comments", ['body' => 'Xong rồi']);
        $this->assertSame(['comment', 'status'], $types($owner));
        $this->assertSame(['comment'], $types($admin));

        // Mở việc là đã đọc, chỉ của người mở.
        $this->actingAs($owner)->get($url)->assertInertia(fn (Page $page) => $page->where('inbox.unread', 0)->count('inbox.items', 2));
        $this->assertSame(1, InboxItem::summary($admin->fresh())['unread']);

        // Mất quyền vào dự án riêng tư thì không còn thấy tên việc.
        $this->assertNotEmpty($types($member));
        $this->private->members()->detach($member);
        $this->assertSame(['unread' => 0, 'items' => []], [...($s = InboxItem::summary($member->fresh())), 'items' => $s['items']->all()]);
    }

    public function test_folder_icon_can_be_a_preset_or_a_safe_upload(): void
    {
        Storage::fake('public');
        $this->actingAs($this->u['admin']);
        $save = fn (array $data, string $to = '') => $this->post("/w/acme/folders{$to}", ['name' => 'F', 'project_ids' => null, ...$data]);
        $save(['icon' => 'shop', 'color' => 3])->assertSessionHasNoErrors();
        $folder = $this->w->folders()->sole();
        $this->assertSame(['shop', 3], [$folder->icon, $folder->color]);

        // Không trỏ được tới tệp tuỳ ý, không nhận SVG.
        $put = ['_method' => 'put'];
        $save([...$put, 'icon' => '../../.env'], "/{$folder->id}")->assertSessionHasErrors('icon');
        $save([...$put, 'icon' => 'workspaces/khac.png'], "/{$folder->id}")->assertSessionHasErrors('icon');
        $svg = UploadedFile::fake()->createWithContent('x.svg', '<svg xmlns="http://www.w3.org/2000/svg"></svg>');
        $save([...$put, 'file' => $svg], "/{$folder->id}")->assertSessionHasErrors('file');

        $save([...$put, 'file' => UploadedFile::fake()->image('a.png', 64, 64)], "/{$folder->id}")->assertSessionHasNoErrors();
        $path = $folder->fresh()->icon;
        Storage::disk('public')->assertExists($path);
        // Lưu lại mà không đổi icon thì ảnh vẫn còn; đổi sang icon có sẵn thì ảnh được dọn.
        $save([...$put, 'icon' => $path], "/{$folder->id}")->assertSessionHasNoErrors();
        Storage::disk('public')->assertExists($path);
        $save([...$put, 'icon' => 'code'], "/{$folder->id}")->assertSessionHasNoErrors();
        Storage::disk('public')->assertMissing($path);
    }

    public function test_folders_do_not_leak_and_deleting_one_trashes_its_projects(): void
    {
        $other = Workspace::create(['name' => 'Other', 'slug' => 'other']);
        $foreign = $other->projects()->create(['name' => 'X', 'key' => 'XX']);
        $this->actingAs($this->u['member'])->post('/w/acme/folders', ['name' => 'F', 'project_ids' => []])->assertForbidden();

        $this->actingAs($this->u['admin']);
        $this->post('/w/acme/folders', ['name' => 'F', 'project_ids' => [$foreign->id]])->assertSessionHasErrors('project_ids.0');
        $this->post('/w/acme/folders', ['name' => 'Chung', 'project_ids' => [$this->open->id, $this->private->id]])->assertSessionHasNoErrors();
        $this->post('/w/acme/folders', ['name' => 'Kín', 'project_ids' => [$this->private->id]])->assertSessionHasNoErrors();
        [$shared, $secret] = $this->w->folders()->orderBy('name')->get()->all();
        $this->assertSame([$shared->id, $secret->id], [$this->open->fresh()->folder_id, $this->private->fresh()->folder_id]);

        // Thư mục chỉ chứa dự án riêng tư thì thành viên thường không thấy tên.
        $this->actingAs($this->u['member'])->get('/w/acme')
            ->assertInertia(fn (Page $p) => $p->has('workspace.folders', 1)->where('workspace.folders.0.name', 'Chung'));

        $this->actingAs($this->u['admin'])->delete("/w/other/folders/{$shared->id}")->assertNotFound();
        $this->delete("/w/acme/folders/{$shared->id}")->assertRedirect('/w/acme');
        $this->assertSoftDeleted($this->open);
        $this->assertNotSoftDeleted($this->private);
        // Khôi phục được, và nằm ngoài vì thư mục không còn.
        $this->post("/w/acme/trash/project/{$this->open->id}")->assertRedirect();
        $this->assertNotSoftDeleted($this->open);
        $this->assertNull($this->open->fresh()->folder_id);
    }

    public function test_documents_follow_project_roles_and_reject_stale_saves(): void
    {
        $this->open->members()->attach($this->u['guest'], ['role' => 'viewer']);
        $this->actingAs($this->u['member'])->post('/w/acme/p/OPEN/docs')->assertRedirect();
        $url = '/w/acme/p/OPEN/docs/'.$this->open->documents()->sole()->id;

        $this->patch($url, ['title' => 'A', 'content' => '<p>một</p>', 'version' => 1])->assertSessionHasNoErrors();
        $this->actingAs($this->u['owner'])->patch($url, ['title' => 'B', 'content' => '<p>đè</p>', 'version' => 1])->assertSessionHasErrors('version');
        $this->assertStringContainsString('một', $this->open->documents()->sole()->content);

        $this->actingAs($this->u['guest'])->get($url)->assertOk();
        $this->patch($url, ['title' => 'C', 'version' => 2])->assertForbidden();
        $this->delete($url)->assertForbidden();
        $this->actingAs($this->u['admin'])->get(str_replace('OPEN', 'PRIV', $url))->assertNotFound();
        $this->actingAs($this->u['member'])->get('/w/acme/p/PRIV/docs')->assertNotFound();
        $this->delete($url)->assertRedirect();
        $this->assertSame(0, $this->open->documents()->count());
    }

    public function test_rich_text_is_sanitized(): void
    {
        $this->open->addTask($this->u['owner'], ['title' => 'T']);
        $this->actingAs($this->u['owner'])->patch('/w/acme/p/OPEN/1', ['description' => '<p onclick="x()">Chào <strong>bạn</strong><script>alert(1)</script><a href="javascript:alert(1)">a</a><a href="https://foup.test/x">b</a><img src=x onerror=alert(1)></p>']);
        $html = $this->open->tasks()->sole()->description;
        $this->assertStringContainsString('<strong>bạn</strong>', $html);
        $this->assertStringContainsString('href="https://foup.test/x"', $html);
        foreach (['onclick', 'script', 'javascript', '<img', 'onerror'] as $bad) {
            $this->assertStringNotContainsString($bad, $html);
        }
        // Nội dung dài không bị cắt cụt; nội dung rỗng thành null.
        $long = str_repeat('Đoạn văn. ', 1900);
        $this->patch('/w/acme/p/OPEN/1', ['description' => "<p>{$long}KẾT</p>"])->assertSessionHasNoErrors();
        $this->assertStringContainsString('KẾT', $this->open->tasks()->sole()->description);
        $this->patch('/w/acme/p/OPEN/1', ['description' => '<p></p>']);
        $this->assertNull($this->open->tasks()->sole()->description);
    }

    public function test_only_a_verified_owner_of_the_invited_email_is_notified(): void
    {
        $outsider = $this->u['outsider'];
        $thief = User::factory()->create();
        $invite = function (string $email) {
            $this->actingAs($this->u['admin'])->post('/w/acme/invitations', ['email' => $email, 'role' => 'member'])->assertSessionHasNoErrors();

            return $this->w->invitations()->where('email', $email)->sole()->token;
        };
        $sees = fn (User $user, int $count) => $this->actingAs($user->fresh())->get('/account')->assertInertia(fn (Page $p) => $p->has('invites', $count));

        $token = $invite($outsider->email);
        $sees($outsider, 1);
        $sees($thief, 0);

        // Đổi sang email được mời không làm lộ lời mời, cho tới khi chứng minh được email là của mình.
        $invite('chua-co@example.com');
        $this->actingAs($thief)->put('/account', ['name' => 'X', 'email' => 'chua-co@example.com', 'current_password' => 'password'])->assertSessionHasNoErrors();
        $sees($thief, 0);
        $thief->fresh()->markEmailAsVerified();
        $sees($thief, 1);

        $this->delete("/invites/{$token}")->assertForbidden();
        $this->actingAs($outsider)->delete("/invites/{$token}")->assertRedirect();
        $sees($outsider, 0);
        $this->get("/invites/{$token}")->assertNotFound();
    }

    public function test_guest_sees_the_invitation_then_returns_to_it_after_signing_up(): void
    {
        $this->w->invitations()->create(['email' => 'moi@example.com', 'role' => 'guest', 'token' => 'abc', 'expires_at' => now()->addDay()]);
        $this->get('/invites/abc')->assertInertia(fn (Page $p) => $p->where('invite.workspace.name', $this->w->name)->where('invite.matches', false));
        $this->post('/register', ['name' => 'Mới', 'email' => 'moi@example.com', 'password' => 'matkhau123'])->assertRedirect('/invites/abc');
        $this->post('/invites/abc')->assertRedirect('/w/acme');
    }

    public function test_expired_invitation_is_rejected(): void
    {
        $this->w->invitations()->create(['email' => $this->u['outsider']->email, 'role' => 'admin', 'token' => 'abc', 'expires_at' => now()->subMinute()]);
        $this->actingAs($this->u['outsider'])->post('/invites/abc')->assertNotFound();
    }

    public function test_system_admin_manages_accounts_but_not_workspace_content(): void
    {
        $root = User::factory()->create();
        $root->forceFill(['is_admin' => true])->save();
        $victim = $this->u['member'];

        $this->actingAs($this->u['owner'])->get('/admin')->assertForbidden();
        $this->actingAs($root)->get('/admin')->assertOk()
            // Danh sách của sidebar không bị trang quản trị ghi đè.
            ->assertInertia(fn (Page $p) => $p->where('workspaces', [])->has('allWorkspaces.data', 1));
        $this->get('/w/acme')->assertNotFound();
        $this->patch("/admin/users/{$root->id}", ['is_admin' => false])->assertForbidden();
        $this->patch("/admin/users/{$victim->id}", ['locked' => true])->assertRedirect();

        $this->actingAs($victim->fresh())->get('/w/acme')->assertRedirect('/login');
        $this->post('/login', ['email' => $victim->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_register_login_and_account(): void
    {
        $this->post('/register', ['name' => 'Mới', 'email' => 'new@foup.test', 'password' => 'matkhau123', 'is_admin' => 1])->assertRedirect('/');
        $user = User::where('email', 'new@foup.test')->sole();
        $this->assertFalse($user->is_admin);
        $this->post('/workspaces', ['name' => 'Acme'])->assertRedirect();
        $this->assertSame('owner', $user->workspaces()->sole()->pivot->role);
        $this->put('/account', ['name' => 'Mới', 'email' => 'new@foup.test', 'password' => 'khacnhau1', 'current_password' => 'sai'])
            ->assertSessionHasErrors('current_password');
        $this->put('/account', ['name' => 'Đổi', 'email' => 'new@foup.test', 'password' => 'khacnhau1', 'current_password' => 'matkhau123'])
            ->assertSessionHasNoErrors();
        $this->put('/account', ['name' => 'Đổi', 'email' => 'new@foup.test'])->assertSessionHasNoErrors();
        $this->get('/account')->assertOk();
        $this->post('/logout');
        $this->post('/login', ['email' => 'new@foup.test', 'password' => 'khacnhau1'])->assertRedirect('/');
        $this->assertAuthenticated();
    }

    public function test_new_account_can_use_the_app_without_a_workspace(): void
    {
        $this->post('/register', ['name' => 'Mới', 'email' => 'moi@example.com', 'password' => 'password'])->assertRedirect('/');
        $this->get('/')->assertOk()->assertInertia(fn (Page $p) => $p->component('Home', false)->where('workspaces', []));
        $this->get('/account')->assertOk();
        $this->get('/account/mcp')->assertOk();
        $this->post('/workspaces', ['name' => 'Nhóm mới'])->assertRedirect('/w/nhom-moi');
        $this->get('/')->assertRedirect('/w/nhom-moi');
    }
}
