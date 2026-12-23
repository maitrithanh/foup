<?php

namespace App\Support;

use League\CommonMark\CommonMarkConverter;
use League\CommonMark\Extension\Autolink\AutolinkExtension;
use League\CommonMark\Extension\Strikethrough\StrikethroughExtension;
use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

class RichText
{
    /** Công cụ AI viết Markdown; HTML có sẵn trong đó được giữ lại rồi lọc như thường. */
    public static function fromMarkdown(string $markdown): ?string
    {
        $converter = new CommonMarkConverter;
        $converter->getEnvironment()->addExtension(new StrikethroughExtension)->addExtension(new AutolinkExtension);
        $html = (string) $converter->convert($markdown);

        return self::clean(preg_replace(['~<(/?)del>~', '~<(/?)h[4-6]\b~'], ['<$1s>', '<$1h3'], $html));
    }

    /** Chỉ giữ các thẻ mà trình soạn thảo tạo ra. Nội dung rỗng trả về null. */
    public static function clean(?string $html): ?string
    {
        $config = (new HtmlSanitizerConfig)
            ->withMaxInputLength(-1) // độ dài đã kiểm tra ở validate; mặc định sẽ cắt cụt nội dung
            // Thẻ không hỗ trợ: bỏ thẻ nhưng giữ chữ bên trong.
            ->blockElement('div')->blockElement('span')->blockElement('table')->blockElement('thead')
            ->blockElement('tbody')->blockElement('tr')->blockElement('td')->blockElement('th')
            // Ảnh và tệp tải lên nằm ở /files/{id}; ảnh từ nơi khác bị bỏ ở dưới.
            ->allowElement('img', ['src', 'alt'])->allowRelativeMedias()->allowRelativeLinks()->allowMediaSchemes([])
            ->allowElement('a', ['href'])
            ->allowElement('ol', ['start'])
            ->allowLinkSchemes(['http', 'https', 'mailto', 'tel'])
            ->forceAttribute('a', 'rel', 'noopener noreferrer nofollow')
            ->forceAttribute('a', 'target', '_blank');
        foreach (['p', 'br', 'strong', 'em', 's', 'u', 'code', 'pre', 'blockquote', 'h1', 'h2', 'h3', 'ul', 'li', 'hr'] as $tag) {
            $config = $config->allowElement($tag);
        }
        $clean = (new HtmlSanitizer($config))->sanitize((string) $html);

        $clean = preg_replace('~<img(?![^>]*\ssrc="/files/\d+")[^>]*>~i', '', $clean);

        return trim(strip_tags($clean, '<hr><img>')) === '' ? null : $clean;
    }
}
