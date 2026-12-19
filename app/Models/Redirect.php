<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Redirect extends Model
{
    public const CODES = [301, 302, 307, 308];

    protected $guarded = [];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'status_code' => 'integer'];
    }

    /** "/Old-Page/?x=1" => "/Old-Page"  (leading slash, no query, no trailing slash). */
    public static function normalize(string $path): string
    {
        $path = parse_url(trim($path), PHP_URL_PATH) ?: '/';
        $path = '/'.ltrim($path, '/');

        return $path === '/' ? '/' : rtrim($path, '/');
    }

    public static function lookup(string $path): ?self
    {
        return static::where('from_path', static::normalize($path))->where('is_active', true)->first();
    }
}
