<?php

namespace App\Http\Controllers\Api;

use App\Models\NotFoundLog;
use App\Models\Redirect;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class RedirectController extends CrudController
{
    protected string $modelClass = Redirect::class;

    protected function rules(?Model $model = null): array
    {
        return [
            'from_path' => ['required', 'string', 'max:250'],
            'to_url' => ['required', 'string', 'max:500', 'regex:#^(/|https?://)\S*$#i'],
            'status_code' => ['required', Rule::in(Redirect::CODES)],
            'is_active' => ['boolean'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }

    protected function prepare(array $data, ?Model $model = null): array
    {
        $data['from_path'] = Redirect::normalize($data['from_path']);
        $dup = Redirect::where('from_path', $data['from_path'])->when($model, fn ($q) => $q->where('id', '!=', $model->id))->exists();
        $target = str_starts_with($data['to_url'], '/') ? Redirect::normalize($data['to_url']) : null;

        $error = null;
        if ($data['from_path'] === '/') {
            $error = 'The home page cannot be redirected.';
        } elseif ($dup) {
            $error = 'A redirect from this URL already exists.';
        } elseif ($target === $data['from_path']) {
            $error = 'The redirect points to itself.';
        } elseif ($target && Redirect::where('from_path', $target)->where('is_active', true)->where('to_url', $data['from_path'])->exists()) {
            $error = 'This would create a redirect loop.';
        }
        if ($error) {
            throw ValidationException::withMessages(['from_path' => [$error]]);
        }

        $data['is_active'] = $data['is_active'] ?? true;
        // The URL is no longer a 404 once it has a redirect.
        NotFoundLog::where('path', $data['from_path'])->delete();

        return $data;
    }

    protected function ordered(Builder $q): void
    {
        $q->orderByDesc('id');
    }
}
