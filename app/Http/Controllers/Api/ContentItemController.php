<?php

namespace App\Http\Controllers\Api;

use App\Models\ContentItem;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ContentItemController extends CrudController
{
    protected string $modelClass = ContentItem::class;

    protected function rules(?Model $model = null): array
    {
        return [
            'type' => ['required', Rule::in(array_keys(ContentItem::TYPES))],
            'title' => ['required', 'string', 'max:255'],
            'body' => ['nullable', 'string', 'max:2000'],
            'meta' => ['nullable', 'string', 'max:255'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'is_active' => ['boolean'],
        ];
    }

    protected function prepare(array $data, ?Model $model = null): array
    {
        $data['sort_order'] = $data['sort_order'] ?? 0;

        return $data;
    }

    protected function filter(Builder $q, Request $r): void
    {
        if ($r->filled('type')) {
            $q->where('type', $r->query('type'));
        }
    }

    protected function ordered(Builder $q): void
    {
        $q->orderBy('type')->orderBy('sort_order')->orderBy('id');
    }

    public function types()
    {
        return response()->json(['data' => ContentItem::TYPES]);
    }
}
