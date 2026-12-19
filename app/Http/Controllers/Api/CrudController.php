<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** Tiny JSON CRUD base used by every admin resource. */
abstract class CrudController extends Controller
{
    /** @var class-string<Model> */
    protected string $modelClass;

    /** 0 = return everything, otherwise paginate. */
    protected int $perPage = 0;

    abstract protected function rules(?Model $model = null): array;

    protected function prepare(array $data, ?Model $model = null): array
    {
        return $data;
    }

    protected function filter(Builder $q, Request $r): void {}

    protected function ordered(Builder $q): void
    {
        $q->orderBy('sort_order')->orderBy('id');
    }

    public function index(Request $request)
    {
        $q = ($this->modelClass)::query();
        $this->filter($q, $request);
        $this->ordered($q);

        return $this->perPage
            ? response()->json($q->paginate($this->perPage))
            : response()->json(['data' => $q->get()]);
    }

    public function show(string $id)
    {
        return response()->json(['data' => ($this->modelClass)::findOrFail($id)]);
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules());
        $model = ($this->modelClass)::create($this->prepare($data));

        return response()->json(['data' => $model->fresh()], 201);
    }

    public function update(Request $request, string $id)
    {
        $model = ($this->modelClass)::findOrFail($id);
        $data = $request->validate($this->rules($model));
        $model->update($this->prepare($data, $model));

        return response()->json(['data' => $model->fresh()]);
    }

    public function destroy(string $id)
    {
        ($this->modelClass)::findOrFail($id)->delete();

        return response()->noContent();
    }

    protected function uniqueSlug(string $source, ?Model $ignore = null): string
    {
        $base = Str::slug($source) ?: 'item';
        $slug = $base;
        $i = 2;
        while (($this->modelClass)::where('slug', $slug)->when($ignore, fn ($q) => $q->where('id', '!=', $ignore->id))->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}
