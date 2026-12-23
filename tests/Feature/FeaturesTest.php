<?php

namespace Tests\Feature;

use App\Models\Attachment;
use App\Models\InboxItem;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Models\Workspace;
use App\Notifications\WorkspaceInvite;
use App\Support\RichText;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Page;
use Tests\TestCase;

class FeaturesTest extends TestCase
{
    use RefreshDatabase;

    private Workspace $w;

    private Project $p;

    private User $owner;

    private User $member;

    private User $outsider;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        Storage::fake('local');
        Notification::fake();
        $this->w = Workspace::create(['name' => 'Acme', 'slug' => 'acme']);
        [$this->owner, $this->member, $this->outsider] = [
            User::factory()->create(['name' => 'An']), User::factory()->create(['name' => 'An Bình', 'email' => 'binh@x.vn']), User::factory()->create(),
        ];
        $this->w->members()->attach([$this->owner->id => ['role' => 'owner'], $this->member->id => ['role' => 'member']]);
        $this->p = $this->w->projects()->create(['name' => 'Web', 'key' => 'WEB']);
        $this->actingAs($this->owner);
    }

    private function task(string $title = 'Việc', array $extra = [], ?User $by = null): Task
    {
        return $this->p->addTask($by ?? $this->owner, ['title' => $title, ...$extra]);
    }

    public function test_password_reset_link_works_once_and_never_reveals_accounts(): void
    {
        auth()->logout();
        config(['app.url' => 'https://foup.vn']);
        $token = $this->member->createToken('ai')->accessToken;
        $known = $this->withHeader('Host', 'ke-xau.test')->post('/forgot-password', ['email' => 'binh@x.vn']);
        $unknown = $this->post('/forgot-password', ['email' => 'khong@co.vn']);
        $this->assertSame($known->getStatusCode(), $unknown->getStatusCode());
        $this->assertSame($known->getSession()->get('sent'), true);
        Notification::assertCount(1);

        $link = '';
        Notification::assertSentTo($this->member, ResetPassword::class, function ($n) use (&$link) {
            return str_starts_with($link = $n->toMail($this->member)->actionUrl, 'https://foup.vn/reset-password/');
        });
        preg_match('~reset-password/(\w+)~', $link, $m);
        $data = ['token' => $m[1], 'email' => 'binh@x.vn', 'password' => 'matkhaumoi'];
        $this->post('/reset-password', [...$data, 'token' => 'sai'])->assertSessionHasErrors('email');
        $this->post('/reset-password', $data)->assertRedirect('/login?email=binh%40x.vn');
        $this->assertTrue(Hash::check('matkhaumoi', $this->member->fresh()->password));
        $this->assertModelMissing($token);
        $this->post('/reset-password', $data)->assertSessionHasErrors('email');
    }

    public function test_only_verified_email_sees_invites_and_changing_email_needs_password(): void
    {
        $this->w->invitations()->create(['email' => $this->outsider->email, 'role' => 'member', 'token' => 'tok', 'expires_at' => now()->addDay()]);
        $this->assertCount(1, $this->outsider->pendingInvitations());
        $this->actingAs($this->outsider)->put('/account', ['name' => 'X', 'email' => 'moi@x.vn'])->assertSessionHasErrors('current_password');
        $this->put('/account', ['name' => 'X', 'email' => 'moi@x.vn', 'current_password' => 'password'])->assertSessionHasNoErrors();
        $user = $this->outsider->fresh();
        $this->assertFalse($user->hasVerifiedEmail());
        $this->w->invitations()->update(['email' => 'moi@x.vn']);
        $this->assertCount(0, $user->pendingInvitations());

        $link = '';
        Notification::assertSentTo($user, VerifyEmail::class, function ($n) use (&$link, $user) {
            return (bool) $link = $n->toMail($user)->actionUrl;
        });
        $path = parse_url($link, PHP_URL_PATH).'?'.parse_url($link, PHP_URL_QUERY);
        $this->get($path.'0')->assertForbidden();
        $this->actingAs($this->member)->get($path)->assertForbidden();
        $this->actingAs($user)->get($path)->assertRedirect('/');
        $this->assertCount(1, $user->fresh()->pendingInvitations());
    }

    public function test_invites_are_mailed_only_when_mail_is_configured(): void
    {
        $this->post('/w/acme/invitations', ['email' => 'a@x.vn', 'role' => 'member']);
        Notification::assertNothingSent();
        config(['mail.default' => 'smtp']);
        $this->post('/w/acme/invitations', ['email' => 'b@x.vn', 'role' => 'member']);
        Notification::assertSentOnDemand(WorkspaceInvite::class, fn ($n, $c, $to) => $to->routes['mail'] === 'b@x.vn' && str_contains($n->toMail()->actionUrl, '/invites/'));
    }

    public function test_background_updates_still_arrive_after_a_deploy(): void
    {
        $task = $this->task('Việc');
        $old = ['X-Inertia' => 'true', 'X-Inertia-Version' => 'ban-cu'];
        $partial = $old + ['X-Inertia-Partial-Component' => 'Project', 'X-Inertia-Partial-Data' => 'task'];
        $url = "/w/acme/p/WEB/{$task->number}";

        $this->get($url, $partial)->assertOk()->assertJsonPath('version', 'ban-cu')->assertJsonPath('props.task.title', 'Việc');
        $this->flushHeaders()->get($url, $old)->assertStatus(409);
    }

    public function test_trash_restores_a_task_with_only_the_subtasks_deleted_with_it(): void
    {
        $parent = $this->task('Cha');
        $early = $this->task('Xoá trước', ['parent_id' => $parent->id]);
        $child = $this->task('Con', ['parent_id' => $parent->id]);
        $this->delete("/w/acme/p/WEB/{$early->number}");
        $this->travel(5)->seconds();
        $this->delete("/w/acme/p/WEB/{$parent->number}")->assertRedirect('/w/acme/p/WEB')->assertInertiaFlash('undo', "/w/acme/trash/task/{$parent->id}");
        $this->get("/w/acme/p/WEB/{$child->number}")->assertNotFound();
        $this->get('/w/acme/p/WEB')->assertInertia(fn (Page $page) => $page->count('tasks', 0));
        $this->get('/w/acme/trash')->assertInertia(fn (Page $page) => $page->count('items', 1)->where('items.0.title', 'Cha')->where('items.0.days', 30));

        // Người khác không tạo việc này nên không thấy và không khôi phục được.
        $this->actingAs($this->member)->get('/w/acme/trash')->assertInertia(fn (Page $page) => $page->count('items', 0));
        $this->post("/w/acme/trash/task/{$parent->id}")->assertForbidden();
        $this->actingAs($this->outsider)->post("/w/acme/trash/task/{$parent->id}")->assertNotFound();

        $this->actingAs($this->owner)->post("/w/acme/trash/task/{$parent->id}");
        $this->assertSame([false, true, false], [$parent->fresh()->trashed(), Task::withTrashed()->find($early->id)->trashed(), Task::withTrashed()->find($child->id)->trashed()]);
    }

    public function test_trashed_project_and_workspace_hide_everything_until_restored(): void
    {
        $task = $this->task('Bí mật');
        $file = Attachment::upload($this->p->id, UploadedFile::fake()->image('a.png'), $this->owner, ['task_id' => $task->id]);
        $this->delete('/w/acme/p/WEB');
        $this->get('/w/acme/p/WEB')->assertNotFound();
        $this->get("/files/{$file->id}")->assertNotFound();
        $this->getJson('/w/acme/search?q=Bí mật')->assertExactJson([]);
        $this->post('/w/acme/projects', ['name' => 'Mới', 'key' => 'WEB', 'is_private' => false])->assertSessionHasErrors('key');
        $this->actingAs($this->member)->post("/w/acme/trash/project/{$this->p->id}")->assertForbidden();
        $this->actingAs($this->owner)->post("/w/acme/trash/project/{$this->p->id}");
        $this->get("/files/{$file->id}")->assertOk();

        $this->delete('/w/acme', ['confirm' => 'Acme'])->assertRedirect('/');
        $this->get('/w/acme')->assertNotFound();
        $this->get("/files/{$file->id}")->assertNotFound();
        $this->actingAs($this->member)->post("/workspaces/{$this->w->id}/restore")->assertNotFound();
        $this->actingAs($this->owner)->get('/workspaces/new')->assertInertia(fn (Page $page) => $page->count('trashed', 1));
        $this->post("/workspaces/{$this->w->id}/restore")->assertRedirect('/w/acme');

        // Quá 30 ngày thì mất hẳn, cả tệp.
        $this->delete('/w/acme/p/WEB');
        $this->travel(31)->days();
        $this->artisan('trash:purge');
        $this->assertModelMissing($this->p);
        Storage::disk('local')->assertMissing($file->path);
    }

    public function test_files_follow_project_access_and_never_run_in_the_browser(): void
    {
        $task = $this->task();
        $url = "/w/acme/p/WEB/{$task->number}";
        $html = UploadedFile::fake()->createWithContent('x.html', '<script>alert(1)</script>');
        $this->post("{$url}/files", ['file' => $html])->assertSessionHasNoErrors();
        $file = $task->files()->sole();
        $response = $this->get("/files/{$file->id}")->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringStartsWith('attachment', $response->headers->get('Content-Disposition'));
        $this->actingAs($this->outsider)->get("/files/{$file->id}")->assertNotFound();
        $this->actingAs($this->member)->delete("/files/{$file->id}")->assertForbidden();

        // Bình luận chỉ có tệp vẫn gửi được; xoá bình luận thì tệp mất theo.
        $this->post("{$url}/comments", ['files' => [UploadedFile::fake()->image('b.png')]])->assertSessionHasNoErrors();
        $this->post("{$url}/comments", ['body' => ''])->assertSessionHasErrors('body');
        $comment = $task->comments()->sole();
        $path = $comment->files()->sole()->path;
        $this->delete("{$url}/comments/{$comment->id}");
        Storage::disk('local')->assertMissing($path);

        $big = UploadedFile::fake()->create('to.bin', intdiv(Attachment::maxBytes(), 1024) + 1);
        $this->post("{$url}/files", ['file' => $big])->assertSessionHasErrors('file');
        // Việc bị xoá hẳn thì tệp cũng mất.
        $this->actingAs($this->owner)->delete($url);
        $this->delete("/w/acme/trash/task/{$task->id}");
        Storage::disk('local')->assertMissing($file->path);
    }

    public function test_rich_text_keeps_only_uploaded_images(): void
    {
        $this->assertSame('<p>a<img src="/files/12" alt="x" /></p>', RichText::clean('<p>a<img src="/files/12" alt="x" onerror="x()"><img src="https://theo-doi.vn/a.png"><img src="//theo-doi.vn/a.png"><img src="/logout"></p>'));
        $this->assertStringContainsString('href="/files/3"', RichText::clean('<p><a href="/files/3">tệp</a></p>'));
        $this->assertNotNull(RichText::clean('<p><img src="/files/1"></p>'));
    }

    public function test_mentions_notify_the_right_person_once(): void
    {
        $task = $this->task();
        $this->post("/w/acme/p/WEB/{$task->number}/comments", ['body' => 'Nhờ @An Bình xem, cc @'.$this->outsider->name.' và a@anbinh.vn']);
        $comment = $task->comments()->sole();
        $this->assertSame([['id' => $this->member->id, 'name' => 'An Bình']], $comment->mentions);
        $this->assertSame(['mention'], InboxItem::where('user_id', $this->member->id)->pluck('type')->all());
        $this->assertSame(0, InboxItem::where('user_id', $this->outsider->id)->count());
    }

    public function test_labels_are_created_by_name_and_history_records_changes(): void
    {
        $task = $this->task();
        $url = "/w/acme/p/WEB/{$task->number}";
        $this->patch($url, ['labels' => ['Lỗi', 'lỗi ', 'Gấp'], 'priority' => 'high'])->assertSessionHasNoErrors();
        $this->patch($url, ['labels' => ['gấp'], 'position' => 5]);
        $this->patch($url, ['priority' => 'high']);
        $this->assertSame(['Gấp', 'Lỗi'], $this->w->labels()->pluck('name')->all());
        $this->assertSame(
            [['priority', 'none', 'high'], ['labels', null, 'Gấp, Lỗi'], ['labels', 'Lỗi', null]],
            $task->events()->get()->map(fn ($e) => [$e->field, $e->old, $e->new])->all(),
        );
        $label = $this->w->labels()->first();
        $this->actingAs($this->member)->patch("/w/acme/labels/{$label->id}", ['color' => 2])->assertForbidden();
        $this->actingAs($this->owner)->patch("/w/acme/labels/{$label->id}", ['color' => 2])->assertSessionHasNoErrors();
        $this->patch("/w/acme/labels/{$label->id}", ['name' => 'Lỗi'])->assertSessionHasErrors('name');
    }

    public function test_repeating_task_creates_exactly_one_next_task(): void
    {
        $this->travelTo('2027-01-31 09:00');
        $task = $this->task('Báo cáo', ['due_date' => '2027-01-31', 'start_date' => '2027-01-29', 'repeat' => 'monthly', 'assignee_ids' => [$this->member->id]]);
        $this->task('Gom số liệu', ['parent_id' => $task->id, 'status' => 'done']);
        $url = "/w/acme/p/WEB/{$task->number}";
        $this->patch($url, ['status' => 'done']);
        $this->patch($url, ['status' => 'todo']);
        $this->patch($url, ['status' => 'done']);

        $all = $this->p->tasks()->where('title', 'Báo cáo')->orderBy('id')->get();
        $this->assertCount(2, $all);
        $next = $all[1];
        $this->assertSame(['2027-02-28', '2027-02-26', 'monthly', 'todo'], [$next->due_date->toDateString(), $next->start_date->toDateString(), $next->repeat, $next->status]);
        $this->assertNull($all[0]->repeat);
        $this->assertSame([$this->member->id], $next->assignees()->pluck('users.id')->all());
        $this->assertSame(['todo'], $next->subtasks()->pluck('status')->all());

        // Trễ nhiều lượt thì nhảy tới lượt đầu tiên sau hôm nay.
        $late = $this->task('Trực', ['due_date' => '2027-01-04', 'repeat' => 'weekly']);
        $this->patch("/w/acme/p/WEB/{$late->number}", ['status' => 'done']);
        $this->assertSame('2027-02-01', $this->p->tasks()->latest('id')->first()->due_date->toDateString());
    }

    public function test_search_covers_visible_projects_only_and_ignores_accents(): void
    {
        $this->task('Kết nối cổng thanh toán');
        $secret = $this->w->projects()->create(['name' => 'Kín', 'key' => 'KIN', 'is_private' => true]);
        $secret->addTask($this->owner, ['title' => 'Lương thanh toán']);
        $this->p->addDocument($this->owner, 'Quy trình', '<p>Hoàn tiền trong 3 ngày</p>');

        $titles = fn (string $q) => collect($this->getJson('/w/acme/search?q='.urlencode($q))->assertOk()->json())->pluck('title')->all();
        $this->assertCount(2, $titles('thanh toan'));
        $this->assertSame('Kết nối cổng thanh toán', $titles('web-1')[0]);
        $this->assertSame([], $titles('%%'));
        $this->actingAs($this->member);
        $this->assertSame(['Kết nối cổng thanh toán'], $titles('thanh toan'));
        $this->assertSame(['Quy trình'], $titles('hoàn tiền'));
        $this->actingAs($this->outsider)->getJson('/w/acme/search?q=thanh')->assertNotFound();
    }

    public function test_pages_outside_a_workspace_keep_the_last_one_open(): void
    {
        $second = Workspace::create(['name' => 'Zeta', 'slug' => 'zeta']);
        $second->members()->attach($this->owner, ['role' => 'owner']);
        $shows = fn (?string $slug) => $this->get('/account/mcp')->assertInertia(fn (Page $page) => $page->where('workspace.slug', $slug));
        $shows('acme');
        $this->get('/w/zeta');
        $shows('zeta');
        $this->get('/')->assertRedirect('/w/zeta');
        // Không còn là thành viên thì không thấy nữa.
        $second->members()->detach($this->owner);
        $shows('acme');
        $this->actingAs($this->outsider)->get('/account/mcp')->assertInertia(fn (Page $page) => $page->where('workspace', null));
    }

    public function test_members_page_hides_invitations_and_settings_from_members(): void
    {
        Workspace::firstWhere('slug', 'acme')->members()->syncWithoutDetaching([$this->outsider->id => ['role' => 'member']]);
        $this->post('/w/acme/invitations', ['email' => 'moi@foup.test', 'role' => 'member']);
        $this->get('/w/acme/settings')->assertInertia(fn (Page $page) => $page->has('invitations', 1)->has('members.0.joined_at'));
        $this->get('/w/acme/settings/general')->assertOk();
        $this->actingAs($this->outsider)->get('/w/acme/settings')->assertInertia(fn (Page $page) => $page->has('invitations', 0));
        $this->get('/w/acme/settings/general')->assertForbidden();
    }

    public function test_invite_only_mode_accepts_the_invited_email_alone(): void
    {
        config(['app.registration' => false]);
        $this->post('/w/acme/invitations', ['email' => 'Moi@x.vn', 'role' => 'member']);
        auth()->logout();
        $data = ['name' => 'Mới', 'password' => 'matkhau123'];
        $this->post('/register', [...$data, 'email' => 'la@x.vn'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->post('/register', [...$data, 'email' => 'moi@x.vn'])->assertSessionHasNoErrors();
        $this->assertAuthenticated();
    }

    public function test_deleting_an_account_needs_the_password_and_no_owned_workspace(): void
    {
        $task = $this->task('Giữ lại', [], $this->member);
        $this->delete('/account', ['password' => 'password'])->assertSessionHasErrors('password');
        $this->w->delete();
        $this->delete('/account', ['password' => 'password'])->assertSessionHasErrors('password');
        $this->assertModelExists($this->owner);

        $this->member->createToken('ai');
        $this->actingAs($this->member)->delete('/account', ['password' => 'sai'])->assertSessionHasErrors('password');
        $this->delete('/account', ['password' => 'password'])->assertRedirect('/login');
        $this->assertModelMissing($this->member);
        $this->assertDatabaseEmpty('personal_access_tokens');
        $this->assertNull($task->fresh()->creator_id);
        $this->assertGuest();
    }

    public function test_pages_send_security_headers(): void
    {
        $response = $this->get('/account')->assertHeader('X-Frame-Options', 'DENY')->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString("frame-ancestors 'none'", $response->headers->get('Content-Security-Policy'));
        $response->assertHeaderMissing('Strict-Transport-Security');
        $this->get('https://localhost/account')->assertHeader('Strict-Transport-Security');
    }
}
