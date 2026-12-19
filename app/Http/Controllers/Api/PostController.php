<?php

namespace App\Http\Controllers\Api;

use App\Models\Post;
use App\Models\Redirect;
use App\Services\SeoScorer;
use App\Support\Html;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PostController extends CrudController
{
    protected string $modelClass = Post::class;

    protected int $perPage = 15;

    public function __construct(private SeoScorer $scorer) {}

    protected function rules(?Model $model = null): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:190'],
            'excerpt' => ['nullable', 'string', 'max:600'],
            'content' => ['nullable', 'string'],
            'cover_image' => ['nullable', 'string', 'max:500'],
            'cover_alt' => ['nullable', 'string', 'max:255'],
            'status' => ['required', Rule::in(['draft', 'pending', 'published'])],
            'published_at' => ['nullable', 'date'],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:500'],
            'focus_keyword' => ['nullable', 'string', 'max:120'],
            'canonical_url' => ['nullable', 'url', 'max:500'],
            'noindex' => ['boolean'],
        ];
    }

    /** Authors only ever see and touch their own posts; editors and SEO managers see all of them. */
    private function canSeeAll(): bool
    {
        return auth()->user()->hasPermission('posts.all');
    }

    private function canPublish(): bool
    {
        return auth()->user()->hasPermission('posts.publish');
    }

    private function guardPost(Post $post, string $action): void
    {
        $user = auth()->user();
        $own = $post->author_id === $user->id;

        $allowed = match ($action) {
            // Reading / editing: all posts for posts.all; own posts that are not live yet for authors.
            'edit' => $this->canSeeAll() || ($own && $user->hasPermission('posts.own') && $post->status !== 'published'),
            // Deleting is a publishing-level action, except for an author's own unpublished posts.
            'delete' => $this->canPublish() || ($own && $user->hasPermission('posts.own') && $post->status !== 'published'),
            default => false,
        };

        abort_unless($allowed, 403, $own ? 'Published posts can only be changed by an editor.' : 'You can only work on your own posts.');
    }

    public function show(string $id)
    {
        $post = Post::findOrFail($id);
        // Authors may open their own published posts read-only (the editor still blocks saving).
        abort_unless($this->canSeeAll() || $post->author_id === auth()->id(), 403, 'You can only work on your own posts.');

        return response()->json(['data' => $post->load('author:id,name')]);
    }

    public function update(Request $request, string $id)
    {
        $this->guardPost(Post::findOrFail($id), 'edit');

        return parent::update($request, $id);
    }

    public function destroy(string $id)
    {
        $this->guardPost(Post::findOrFail($id), 'delete');

        return parent::destroy($id);
    }

    protected function prepare(array $data, ?Model $model = null): array
    {
        $data['content'] = Html::clean($data['content'] ?? '');
        $data['slug'] = Post::makeSlug(($data['slug'] ?? '') ?: $data['title'], $model?->id);
        $data['noindex'] = (bool) ($data['noindex'] ?? false);

        // People without the publish permission can only save drafts / submit for review.
        if (! $this->canPublish()) {
            $data['status'] = $model?->status === 'published' ? 'published' : ($data['status'] === 'pending' ? 'pending' : 'draft');
            if ($model) {
                $data['published_at'] = $model->published_at;
            } else {
                $data['published_at'] = null;
            }
        }

        if ($data['status'] === 'published' && empty($data['published_at'])) {
            $data['published_at'] = $model?->published_at ?? now();
        }
        if ($data['status'] !== 'published') {
            $data['published_at'] = $data['published_at'] ?? null;
        }

        // Keep old links alive: changing the slug of a live post creates a 301 from the old URL.
        if ($model && $model->status === 'published' && $model->slug !== $data['slug']) {
            Redirect::where('from_path', '/insights/'.$data['slug'])->delete();
            Redirect::updateOrCreate(
                ['from_path' => '/insights/'.$model->slug],
                ['to_url' => '/insights/'.$data['slug'], 'status_code' => 301, 'is_active' => true, 'note' => 'Automatic: post URL changed']
            );
        }

        $result = $this->scorer->analyze($data + ['id' => $model?->id]);
        $data['seo_score'] = $result['score'];
        $data['seo_report'] = $result;
        $data['author_id'] = $model?->author_id ?? auth()->id();

        return $data;
    }

    protected function filter(Builder $q, Request $r): void
    {
        $q->select(['id', 'title', 'slug', 'status', 'published_at', 'seo_score', 'focus_keyword', 'cover_image', 'updated_at', 'author_id'])
            ->with('author:id,name');

        if (! $this->canSeeAll()) {
            $q->where('author_id', auth()->id());
        }
        if ($r->filled('status')) {
            $q->where('status', $r->query('status'));
        }
        if ($r->filled('q')) {
            $q->where('title', 'like', '%'.$r->query('q').'%');
        }
    }

    protected function ordered(Builder $q): void
    {
        $q->orderByDesc('updated_at');
    }

    /** Re-score every post (after changing scoring rules or bulk-editing). */
    public function rescanAll()
    {
        abort_unless($this->canSeeAll(), 403);

        $count = 0;
        Post::query()->each(function (Post $post) use (&$count) {
            $result = $this->scorer->analyze($post->toArray());
            $post->update(['seo_score' => $result['score'], 'seo_report' => $result]);
            $count++;
        });

        return response()->json(['message' => "Re-scanned $count post(s).", 'count' => $count]);
    }

    /** Live analysis of unsaved editor content. */
    public function analyze(Request $request)
    {
        $data = $request->validate([
            'id' => ['nullable', 'integer'],
            'title' => ['nullable', 'string'], 'slug' => ['nullable', 'string'],
            'content' => ['nullable', 'string'], 'cover_image' => ['nullable', 'string'],
            'cover_alt' => ['nullable', 'string'], 'meta_title' => ['nullable', 'string'],
            'meta_description' => ['nullable', 'string'], 'focus_keyword' => ['nullable', 'string'],
            'canonical_url' => ['nullable', 'string'], 'noindex' => ['nullable', 'boolean'],
        ]);
        $data['content'] = Html::clean($data['content'] ?? '');

        return response()->json($this->scorer->analyze($data));
    }
}
