<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\User;
use App\Models\Workspace;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/** Gọi thẳng /mcp qua HTTP để kiểm tra cả mã truy cập lẫn quyền. */
class McpTest extends TestCase
{
    use RefreshDatabase;

    private Workspace $w;

    private Project $open;

    /** @var array<string, User> */
    private array $u = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->w = Workspace::create(['name' => 'Acme', 'slug' => 'acme', 'mcp_enabled' => true]);
        foreach (['owner', 'member', 'guest'] as $role) {
            $this->u[$role] = User::factory()->create();
            $this->w->members()->attach($this->u[$role], ['role' => $role]);
        }
        $this->u['outsider'] = User::factory()->create();
        $this->open = $this->w->projects()->create(['name' => 'Open', 'key' => 'OPEN']);
        $this->open->members()->attach($this->u['guest'], ['role' => 'viewer']);
        $this->w->projects()->create(['name' => 'Private', 'key' => 'PRIV', 'is_private' => true]);
    }

    private function rpc(?string $token, string $method, array $params = []): TestResponse
    {
        $this->app['auth']->forgetGuards();

        return $this->postJson('/mcp', ['jsonrpc' => '2.0', 'id' => 1, 'method' => $method, 'params' => (object) $params],
            $token ? ['Authorization' => "Bearer $token"] : []);
    }

    /** Trả về [có lỗi, dữ liệu hoặc thông báo]. */
    private function tool(string $role, string $name, array $args = [], array $abilities = ['read', 'write']): array
    {
        $json = $this->rpc($this->u[$role]->createToken('t', $abilities)->plainTextToken, 'tools/call', ['name' => $name, 'arguments' => (object) $args])->json();
        if (isset($json['error'])) {
            return [true, $json['error']['message']];
        }
        $text = $json['result']['content'][0]['text'];

        return [$json['result']['isError'], json_decode($text, true) ?? $text];
    }

    public function test_connection_requires_a_live_token(): void
    {
        $this->rpc(null, 'tools/list')->assertUnauthorized()->assertHeader('WWW-Authenticate');
        $this->rpc('foup_nope', 'tools/list')->assertUnauthorized();
        $this->actingAs($this->u['owner'], 'web');
        $this->postJson('/mcp', ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list'])->assertUnauthorized();

        $member = $this->u['member'];
        $this->rpc($member->createToken('old', ['read'], now()->subMinute())->plainTextToken, 'tools/list')->assertUnauthorized();
        $token = $member->createToken('ok', ['read'])->plainTextToken;
        $this->rpc($token, 'initialize', ['protocolVersion' => '2025-06-18', 'capabilities' => (object) [], 'clientInfo' => ['name' => 't', 'version' => '1']])
            ->assertOk()->assertJsonPath('result.serverInfo.name', 'FoUp');
        $this->rpc($token, 'tools/list')->assertOk()->assertJsonCount(5, 'result.tools');
        $member->forceFill(['locked_at' => now()])->save();
        $this->rpc($token, 'tools/list')->assertUnauthorized();
    }

    public function test_tools_follow_user_permissions(): void
    {
        $keys = fn (string $role) => array_column($this->tool($role, 'list_projects')[1]['workspaces'][0]['projects'] ?? [], 'key');
        $this->assertSame(['OPEN', 'PRIV'], $keys('owner'));
        $this->assertSame(['OPEN'], $keys('member'));
        $this->assertSame([], $keys('outsider'));
        $this->assertTrue($this->tool('member', 'get_project', ['workspace' => 'acme', 'project' => 'PRIV'])[0]);
        $this->assertTrue($this->tool('outsider', 'list_tasks', ['workspace' => 'acme'])[0]);

        $create = ['workspace' => 'acme', 'project' => 'OPEN', 'title' => 'x'];
        $this->assertTrue($this->tool('guest', 'create_task', $create)[0]);
        $this->assertTrue($this->tool('member', 'create_task', $create, ['read'])[0], 'mã chỉ đọc không được ghi');
        $this->assertDatabaseCount('tasks', 0);
        $this->assertFalse($this->tool('member', 'create_task', $create)[0]);
        $this->assertFalse($this->tool('guest', 'add_comment', ['workspace' => 'acme', 'task' => 'OPEN-1', 'body' => 'hi'])[0]);

        $this->w->update(['mcp_enabled' => false]);
        $this->assertSame([], $this->tool('owner', 'list_projects')[1]['workspaces']);
        $this->assertTrue($this->tool('owner', 'get_task', ['workspace' => 'acme', 'task' => 'OPEN-1'])[0]);
    }

    public function test_task_round_trip(): void
    {
        $at = ['workspace' => 'acme'];
        [$error, $made] = $this->tool('member', 'create_task', [...$at, 'project' => 'OPEN', 'title' => 'Việc', 'status' => 'in_progress',
            'assignee_ids' => [$this->u['owner']->id], 'due_date' => '2027-01-05', 'description' => "#### Mục\n\n- **một**\n- ~~hai~~\n\n<script>alert(1)</script>"]);
        $this->assertFalse($error, json_encode($made));
        $this->assertSame('OPEN-1', $made['task']);
        $this->assertFalse($this->tool('member', 'create_task', [...$at, 'project' => 'OPEN', 'title' => 'Con', 'parent' => 'OPEN-1'])[0]);
        $this->assertTrue($this->tool('member', 'create_task', [...$at, 'project' => 'OPEN', 'title' => 'Cháu', 'parent' => 'OPEN-2'])[0]);

        $task = $this->tool('owner', 'get_task', [...$at, 'task' => 'open-1'])[1];
        $this->assertStringContainsString('<h3>Mục</h3>', $task['description']);
        $this->assertStringContainsString('<s>hai</s>', $task['description']);
        $this->assertStringNotContainsString('script', $task['description']);
        $this->assertSame('OPEN-2', $task['subtasks'][0]['task']);

        // Giá trị sai không lưu gì; null xoá hạn chót; trường không gửi thì giữ nguyên.
        $this->assertTrue($this->tool('member', 'update_task', [...$at, 'task' => 'OPEN-1', 'title' => 'Đổi', 'assignee_ids' => [$this->u['guest']->id]])[0]);
        $this->assertFalse($this->tool('member', 'update_task', [...$at, 'task' => 'OPEN-1', 'status' => 'done', 'due_date' => null])[0]);
        $task = $this->tool('owner', 'get_task', [...$at, 'task' => 'OPEN-1'])[1];
        $this->assertSame(['Việc', 'done', null, 1], [$task['title'], $task['status'], $task['due_date'], count($task['assignees'])]);

        $list = $this->tool('owner', 'list_tasks', [...$at, 'assigned_to_me' => true, 'status' => ['done']])[1];
        $this->assertSame([1, 'OPEN-1'], [$list['total'], $list['tasks'][0]['task']]);
    }

    public function test_document_update_does_not_overwrite_newer_version(): void
    {
        $at = ['workspace' => 'acme', 'project' => 'OPEN'];
        $doc = $this->tool('member', 'create_document', [...$at, 'title' => 'Quy trình', 'content' => "# Một\n\nchữ"])[1];
        $edit = [...$at, 'document' => $doc['document'], 'version' => 1, 'content' => 'mới'];
        $this->assertTrue($this->tool('guest', 'update_document', $edit)[0]);
        $this->assertSame([false, 2], [($r = $this->tool('member', 'update_document', $edit))[0], $r[1]['version']]);
        $this->assertTrue($this->tool('member', 'update_document', [...$edit, 'content' => 'đè'])[0]);
        $read = $this->tool('guest', 'get_document', [...$at, 'document' => $doc['document']])[1];
        $this->assertSame(['Quy trình', 2], [$read['title'], $read['version']]);
        $this->assertStringContainsString('mới', $read['content']);
    }

    public function test_tokens_and_workspace_switch_are_managed_on_the_web(): void
    {
        $this->w->update(['mcp_enabled' => false]);
        $this->actingAs($this->u['member'])->put('/w/acme', ['mcp_enabled' => true])->assertForbidden();
        $this->actingAs($this->u['owner'])->put('/w/acme', ['mcp_enabled' => true])->assertRedirect();
        $this->assertTrue($this->w->refresh()->mcp_enabled);
        $this->assertSame('Acme', $this->w->name);

        $this->actingAs($this->u['member'])->post('/account/mcp', ['name' => 'Claude', 'writes' => false, 'days' => 90])->assertSessionHasNoErrors();
        $token = $this->u['member']->tokens()->sole();
        $this->assertSame(['read'], $token->abilities);
        $this->assertTrue($token->expires_at->isFuture());
        $this->actingAs($this->u['owner'])->delete("/account/mcp/{$token->id}");
        $this->assertSame(1, $this->u['member']->tokens()->count(), 'không xoá được mã của người khác');
        $this->actingAs($this->u['member'])->delete("/account/mcp/{$token->id}");
        $this->assertSame(0, $this->u['member']->tokens()->count());
    }
}
