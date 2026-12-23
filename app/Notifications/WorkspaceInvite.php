<?php

namespace App\Notifications;

use App\Models\Invitation;
use App\Support\Mailing;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

class WorkspaceInvite extends Notification
{
    public function __construct(private Invitation $invitation) {}

    public function via(): array
    {
        return ['mail'];
    }

    public function toMail(): MailMessage
    {
        $who = $this->invitation->inviter?->name ?? __('Quản trị viên');
        $workspace = $this->invitation->workspace->name;

        return Mailing::message(__(':who mời bạn vào :workspace', ['who' => $who, 'workspace' => $workspace]), [
            'Workspace' => $workspace,
            __('Vai trò') => ['admin' => __('Quản trị'), 'member' => Str::before(__('Thành viên'), '|'), 'guest' => __('Khách')][$this->invitation->role] ?? __('Chủ sở hữu'),
            __('Hết hạn') => $this->invitation->expires_at->format(__('j/n/Y')),
        ])
            ->line(__('Tham gia để cùng theo dõi việc, tài liệu và tiến độ của nhóm trên FoUp.'))
            ->action(__('Xem lời mời'), Mailing::url("/invites/{$this->invitation->token}"))
            ->line(__('Lời mời chỉ dùng được với đúng địa chỉ email này. Nếu bạn không biết người mời, cứ bỏ qua thư.'));
    }
}
