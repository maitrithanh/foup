<?php

namespace App\Support;

use Illuminate\Notifications\Messages\MailMessage;

class Mailing
{
    /** Mặc định FoUp chỉ ghi thư vào nhật ký; khi đó giao diện không hứa là đã gửi. */
    public static function enabled(): bool
    {
        return ! in_array(config('mail.default'), ['log', 'array', null], true);
    }

    /** Địa chỉ trong thư luôn lấy từ APP_URL: tên miền của yêu cầu có thể bị giả để đánh cắp liên kết. */
    public static function url(string $path): string
    {
        return rtrim(config('app.url'), '/').$path;
    }

    /** @param  array<string, string>  $details  bảng thông tin nhỏ dưới lời mở đầu */
    public static function message(string $subject, array $details = []): MailMessage
    {
        return (new MailMessage)->subject($subject)->greeting($subject)
            ->view(['html' => 'mail.message', 'text' => 'mail.text'], ['details' => $details]);
    }
}
