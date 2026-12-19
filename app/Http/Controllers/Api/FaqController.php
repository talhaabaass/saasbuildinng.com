<?php

namespace App\Http\Controllers\Api;

use App\Models\Faq;
use Illuminate\Database\Eloquent\Model;

class FaqController extends CrudController
{
    protected string $modelClass = Faq::class;

    protected function rules(?Model $model = null): array
    {
        return [
            'question' => ['required', 'string', 'max:255'],
            'answer' => ['required', 'string', 'max:3000'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'is_active' => ['boolean'],
        ];
    }

    protected function prepare(array $data, ?Model $model = null): array
    {
        $data['sort_order'] = $data['sort_order'] ?? 0;

        return $data;
    }
}
