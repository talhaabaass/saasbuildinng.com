<?php

namespace App\Http\Controllers\Api;

use App\Models\Service;
use Illuminate\Database\Eloquent\Model;

class ServiceController extends CrudController
{
    protected string $modelClass = Service::class;

    protected function rules(?Model $model = null): array
    {
        return [
            'title' => ['required', 'string', 'max:190'],
            'short_title' => ['nullable', 'string', 'max:190'],
            'slug' => ['nullable', 'string', 'max:190'],
            'icon' => ['nullable', 'string', 'max:60'],
            'excerpt' => ['nullable', 'string', 'max:1000'],
            'badge' => ['nullable', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:3000'],
            'deliverable' => ['nullable', 'string', 'max:2000'],
            'execute_heading' => ['nullable', 'string', 'max:190'],
            'execute_text' => ['nullable', 'string', 'max:5000'],
            'highlights' => ['nullable', 'array', 'max:8'],
            'highlights.*.title' => ['required', 'string', 'max:190'],
            'highlights.*.text' => ['nullable', 'string', 'max:500'],
            'metrics' => ['nullable', 'string', 'max:255'],
            'cta_label' => ['nullable', 'string', 'max:120'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'is_active' => ['boolean'],
        ];
    }

    protected function prepare(array $data, ?Model $model = null): array
    {
        $data['slug'] = $this->uniqueSlug(($data['slug'] ?? '') ?: $data['title'], $model);
        $data['icon'] = ($data['icon'] ?? '') ?: 'check_circle';
        $data['sort_order'] = $data['sort_order'] ?? 0;

        return $data;
    }
}
