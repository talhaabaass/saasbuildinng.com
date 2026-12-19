<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class ContentItem extends Model
{
    /** type => human label shown in the admin panel. */
    public const TYPES = [
        'trait' => 'Home: hero traits (3)',
        'reason' => 'Home: why link building (3)',
        'about_point' => 'Home: about points',
        'process' => 'Home: campaign steps',
        'standard' => 'Services: standards bar (title/text/icon)',
        'accept' => 'Services: sites we accept',
        'reject' => 'Services: sites we reject',
        'stage' => 'Services: methodology stages (meta = milestone)',
    ];

    protected $guarded = [];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('is_active', true)->orderBy('sort_order')->orderBy('id');
    }

    /** Active items of a type, keyed by type, for the public views. */
    public static function grouped(): \Illuminate\Support\Collection
    {
        return static::active()->get()->groupBy('type');
    }
}
