<?php

namespace App\Http\Controllers\Api;

use App\Models\Inquiry;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class InquiryController extends CrudController
{
    protected string $modelClass = Inquiry::class;

    protected int $perPage = 20;

    protected function rules(?Model $model = null): array
    {
        return ['status' => ['required', Rule::in(Inquiry::STATUSES)]];
    }

    protected function filter(Builder $q, Request $r): void
    {
        if ($r->filled('status')) {
            $q->where('status', $r->query('status'));
        }
        if ($r->filled('q')) {
            $term = '%'.$r->query('q').'%';
            $q->where(fn ($w) => $w->where('email', 'like', $term)->orWhere('website', 'like', $term));
        }
    }

    protected function ordered(Builder $q): void
    {
        $q->orderByDesc('id');
    }
}
