<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Workspace;
use App\Notifications\WorkspaceInvite;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class TranslationTest extends TestCase
{
    use RefreshDatabase;

    public function test_every_sentence_has_an_english_version(): void
    {
        $used = [];
        foreach ([resource_path('js'), resource_path('views'), app_path(), base_path('routes'), base_path('bootstrap')] as $folder) {
            foreach (File::allFiles($folder) as $file) {
                if (! str_contains($file->getPath(), 'bootstrap/cache')) {
                    preg_match_all('/(?:\$t|\btr|\b__)\(\s*\'((?:[^\'\\\\]|\\\\.)*)\'/', $file->getContents(), $found);
                    array_push($used, ...array_map(stripslashes(...), $found[1]));
                }
            }
        }
        $used = array_diff(array_unique($used), ['auth.failed', 'Xoá :name?', '...']);
        $english = json_decode(File::get(lang_path('en.json')), true, flags: JSON_THROW_ON_ERROR);

        $this->assertSame([], array_values(array_diff($used, array_keys($english))), 'Thiếu trong lang/en.json');
        $this->assertSame([], array_values(array_diff(array_keys($english), $used, ['Xoá :name?'])), 'Không còn dùng trong lang/en.json');
        foreach ($english as $vi => $en) {
            preg_match_all('/:[a-z_]+/', $vi, $a);
            preg_match_all('/:[a-z_]+/', explode('|', $en)[0], $b);
            $this->assertEqualsCanonicalizing($a[0], $b[0], $vi);
        }
    }

    public function test_language_follows_the_account_then_the_browser(): void
    {
        $this->withoutVite();
        $this->get('/login')->assertSee('<html lang="vi">', false);
        $this->post('/locale', ['locale' => 'fr'])->assertSessionHasErrors('locale');
        $this->post('/locale', ['locale' => 'en'])->assertPlainCookie('locale', 'en');
        $this->withUnencryptedCookie('locale', 'en')->get('/login')->assertSee('<html lang="en">', false);
        $this->get('/khong-co')->assertNotFound()->assertSee('<html lang="en">', false);
        $this->post('/register', ['name' => 'Jo', 'email' => 'jo@x.vn', 'password' => 'matkhau123']);
        $this->assertSame('en', User::firstWhere('email', 'jo@x.vn')->locale);
        $this->get('/account')->assertSee('<html lang="en">', false);

        // Tài khoản thắng cookie, và lỗi nhập liệu cũng theo ngôn ngữ đó.
        $this->post('/locale', ['locale' => 'vi']);
        $this->assertSame('vi', User::firstWhere('email', 'jo@x.vn')->locale);
        $this->get('/account')->assertSee('<html lang="vi">', false);
        $this->put('/account', ['name' => ''])->assertSessionHasErrors(['name' => 'Không được để trống.']);
    }

    public function test_invitation_email_is_translated(): void
    {
        $inviter = User::factory()->create(['name' => 'An']);
        $workspace = Workspace::create(['name' => 'Acme', 'slug' => 'acme']);
        $invitation = $workspace->invitations()->forceCreate(['workspace_id' => $workspace->id, 'email' => 'jo@x.vn', 'role' => 'member', 'token' => 'abc', 'invited_by' => $inviter->id, 'expires_at' => now()->addWeek()]);
        $html = fn () => (string) (new WorkspaceInvite($invitation))->toMail()->render();
        $this->assertStringContainsString('Thành viên', $html());

        app()->setLocale('en');
        $this->assertStringContainsString('Member', $html());
        $this->assertStringNotContainsString('Members', $html());
        $mail = (new WorkspaceInvite($invitation))->toMail();
        $this->assertSame('An invited you to Acme', $mail->subject);
        $this->assertSame('View invitation', $mail->actionText);
    }
}
