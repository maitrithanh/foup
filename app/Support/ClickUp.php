<?php

namespace App\Support;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;

/** ClickUp API v2, chỉ đọc. */
class ClickUp
{
    public function __construct(private string $token) {}

    /** @param  int  $retries  Số lần chờ và thử lại; 0 khi đang phục vụ một trang web. */
    public function get(string $path, array $query = [], int $retries = 0): array
    {
        for ($attempt = 0; ; $attempt++) {
            try {
                $response = Http::baseUrl(config('services.clickup.url'))
                    ->withHeaders(['Authorization' => $this->token])->acceptJson()->timeout(30)->get($path, $query);
            } catch (ConnectionException) {
                $response = null;
            }
            if ($response?->successful()) {
                return $response->json() ?? [];
            }
            if ($response?->status() === 401) {
                throw new ClickUpException(__('ClickUp không nhận mã này. Hãy tạo mã mới rồi kết nối lại.'));
            }
            if ($response && $response->status() !== 429 && $response->status() < 500) {
                throw new ClickUpException(__('ClickUp từ chối yêu cầu (mã lỗi :status). Có thể danh sách đã bị xoá hoặc mã không còn quyền xem.', ['status' => $response->status()]));
            }
            if ($attempt >= $retries) {
                throw new ClickUpException($response?->status() === 429
                    ? __('ClickUp đang giới hạn số lần gọi. Hãy thử lại sau một phút.')
                    : __('Không gọi được ClickUp. Hãy thử lại sau.'));
            }
            $wait = $response?->status() === 429 ? (int) $response->header('X-RateLimit-Reset') - time() + 1 : 2 ** $attempt;
            Sleep::for(max(1, min($wait, 61)))->seconds();
        }
    }

    /** Mọi danh sách mà mã này xem được: [{id, name, space, folder, private, count}]. */
    public function lists(string $teamId): array
    {
        $lists = [];
        foreach ($this->get("team/$teamId/space", ['archived' => 'false'], 2)['spaces'] ?? [] as $space) {
            $add = function (array $list, ?string $folder) use (&$lists, $space) {
                $lists[] = [
                    'id' => (string) $list['id'],
                    'name' => $list['name'],
                    'space' => $space['name'],
                    'folder' => $folder,
                    'private' => (bool) ($space['private'] ?? false),
                    'count' => (int) ($list['task_count'] ?? 0),
                ];
            };
            $folders = collect($this->get("space/{$space['id']}/folder", ['archived' => 'false'], 2)['folders'] ?? [])->keyBy('id');
            foreach ($folders as $folder) {
                $parent = $folders->get($folder['parent_folder'] ?? '');
                foreach ($folder['lists'] ?? [] as $list) {
                    $add($list, $parent ? "{$parent['name']} / {$folder['name']}" : $folder['name']);
                }
            }
            foreach ($this->get("space/{$space['id']}/list", ['archived' => 'false'], 2)['lists'] ?? [] as $list) {
                $add($list, null);
            }
        }

        return $lists;
    }
}
