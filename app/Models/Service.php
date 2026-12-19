<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Service extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['highlights' => 'array', 'is_active' => 'boolean'];
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true)->orderBy('sort_order')->orderBy('id');
    }

    /** Services that have a full write-up on the Services page. */
    public function scopeDetailed(Builder $q): Builder
    {
        return $q->active()->whereNotNull('execute_text')->where('execute_text', '!=', '');
    }
}
