<?php

namespace App\Http\Controllers\Api;

use App\Models\Page;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;

/** Fixed public page metadata and editable content. */
class PageController extends CrudController
{
    protected string $modelClass = Page::class;

    protected function rules(?Model $model = null): array
    {
        return [
            'title' => ['required', 'string', 'max:190'],
            'slug' => $model
                ? ['sometimes', 'string', Rule::in(['about', 'privacy-policy', 'terms-and-conditions'])]
                : ['required', 'string', Rule::in(['about', 'privacy-policy', 'terms-and-conditions']), Rule::unique('pages', 'slug')],
            'content' => ['nullable', 'string'],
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
