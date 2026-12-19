<?php

namespace App\Http\Controllers\Api;

use App\Models\Package;
use Illuminate\Database\Eloquent\Model;

class PackageController extends CrudController
{
    protected string $modelClass = Package::class;

    protected function rules(?Model $model = null): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'tag' => ['nullable', 'string', 'max:120'],
            'price' => ['required', 'string', 'max:40'],
            'period' => ['nullable', 'string', 'max:40'],
            'description' => ['nullable', 'string', 'max:1000'],
            'features' => ['nullable', 'array', 'max:15'],
            'features.*' => ['nullable', 'string', 'max:255'],
            'cta_label' => ['nullable', 'string', 'max:80'],
            'is_featured' => ['boolean'],
            'badge' => ['nullable', 'string', 'max:60'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'is_active' => ['boolean'],
        ];
    }

    protected function prepare(array $data, ?Model $model = null): array
    {
        $data['features'] = array_values(array_filter($data['features'] ?? [], fn ($f) => trim((string) $f) !== ''));
        $data['period'] = $data['period'] ?? '/ month';
        $data['cta_label'] = ($data['cta_label'] ?? '') ?: 'Get started';
        $data['sort_order'] = $data['sort_order'] ?? 0;

        return $data;
    }
}
