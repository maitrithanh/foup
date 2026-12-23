<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Models\Task;
use App\Models\Workspace;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class SearchController extends Controller
{
    private const LIMIT = 20;

    /**
     * Tìm trong mọi dự án người này xem được. Collation của MySQL lo phần không phân biệt dấu và hoa thường.
     * ponytail: LIKE quét cả bảng, đủ nhanh tới vài chục nghìn việc; lớn hơn thì dùng FULLTEXT.
     */
    public function __invoke(Request $request, Workspace $workspace)
    {
        $q = Str::limit($request->string('q')->trim()->value(), 100, '');
        if (mb_strlen($q) < 2) {
            return response()->json([]);
        }
        $like = '%'.addcslashes($q, '%_\\').'%';
        $visible = fn () => $workspace->projectsVisibleTo($request->user());
        $url = fn (string $name, string $key, ...$rest) => route($name, [$workspace, $key, ...$rest], false);

        $projects = $visible()->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('key', $q))->limit(5)->get()
            ->map(fn ($p) => ['type' => 'project', 'id' => $p->id, 'title' => $p->name, 'hint' => $p->key, 'url' => $url('project', $p->key)]);

        // Gõ đúng mã như WEB-12 thì việc đó đứng đầu.
        [$key, $number] = preg_match('/^([a-z0-9]+)-(\d+)$/i', $q, $m) ? [$m[1], (int) $m[2]] : [null, null];
        $tasks = Task::with('project:id,key,name')->whereIn('project_id', $visible()->reorder()->select('id'))
            ->where(fn ($w) => $w->where('title', 'like', $like)->orWhere('description', 'like', $like)
                ->when($key, fn ($w) => $w->orWhere(fn ($w) => $w->where('number', $number)->whereHas('project', fn ($p) => $p->where('key', $key)))))
            ->orderByRaw('number = ? desc, title like ? desc', [$number ?? 0, $like])->latest('updated_at')->limit(self::LIMIT)
            ->get(['id', 'project_id', 'number', 'title', 'status'])
            ->map(fn ($t) => ['type' => 'task', 'id' => $t->id, 'title' => $t->title, 'status' => $t->status, 'hint' => "{$t->project->key}-{$t->number}", 'url' => $url('project', $t->project->key, $t->number)]);

        $documents = Document::with('project:id,key,name')->whereIn('project_id', $visible()->reorder()->select('id'))
            ->where(fn ($w) => $w->where('title', 'like', $like)->orWhere('content', 'like', $like))
            ->orderByRaw('title like ? desc', [$like])->latest('updated_at')->limit(self::LIMIT)->get(['id', 'project_id', 'title'])
            ->map(fn ($d) => ['type' => 'document', 'id' => $d->id, 'title' => $d->title, 'hint' => $d->project->name, 'url' => $url('document', $d->project->key, $d->id)]);

        return response()->json([...$projects, ...$tasks, ...$documents]);
    }
}
