<?php

namespace App\Http\Controllers\Api;

use App\Models\Page;
use Illuminate\Database\Eloquent\Model;

/** Per-page SEO metadata (list + update only; pages themselves are fixed routes). */
class PageController extends CrudController
{
    protected string $modelClass = Page::class;

    protected function rules(?Model $model = null): array
    {
        return [
            'title' => ['required', 'string', 'max:190'],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:500'],
            'canonical_url' => ['nullable', 'url', 'max:500'],
            'og_image' => ['nullable', 'string', 'max:500'],
            'noindex' => ['boolean'],
        ];
    }

    protected function ordered(\Illuminate\Database\Eloquent\Builder $q): void
    {
        $q->orderBy('id');
    }
}
