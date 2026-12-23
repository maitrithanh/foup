<?php

namespace App\Notifications;

use App\Models\Invitation;
use App\Support\Mailing;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class WorkspaceInvite extends Notification
{
    public function __construct(private Invitation $invitation) {}

    public function via(): array
    {
        return ['mail'];
    }

    public function toMail(): MailMessage
    {
        $who = $this->invitation->inviter?->name ?? 'Quản trị viên';
        $workspace = $this->invitation->workspace->name;

        return Mailing::message("{$who} mời bạn vào {$workspace}", [
            'Workspace' => $workspace,
            'Vai trò' => ['admin' => 'Quản trị', 'member' => 'Thành viên', 'guest' => 'Khách'][$this->invitation->role] ?? 'Chủ sở hữu',
            'Hết hạn' => $this->invitation->expires_at->format('j/n/Y'),
        ])
            ->line('Tham gia để cùng theo dõi việc, tài liệu và tiến độ của nhóm trên FoUp.')
            ->action('Xem lời mời', Mailing::url("/invites/{$this->invitation->token}"))
            ->line('Lời mời chỉ dùng được với đúng địa chỉ email này. Nếu bạn không biết người mời, cứ bỏ qua thư.');
    }
}
