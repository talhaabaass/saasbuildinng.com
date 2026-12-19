<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One row per missing URL, with a hit counter, so broken links can be fixed with a redirect. */
class NotFoundLog extends Model
{
    public const MAX_ROWS = 2000;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['last_seen_at' => 'datetime'];
    }

    public static function record(string $path, ?string $referrer): void
    {
        $path = Redirect::normalize($path);
        if (strlen($path) > 250) {
            return;
        }

        $row = static::where('path', $path)->first();
        if ($row) {
            $row->update(['hits' => $row->hits + 1, 'last_seen_at' => now(), 'referrer' => $referrer ?: $row->referrer]);

            return;
        }
        // Bots can request thousands of random URLs: stop adding new paths once the table is full.
        if (static::count() >= static::MAX_ROWS) {
            return;
        }
        static::create(['path' => $path, 'hits' => 1, 'last_seen_at' => now(), 'referrer' => $referrer ? mb_substr($referrer, 0, 500) : null]);
    }
}
