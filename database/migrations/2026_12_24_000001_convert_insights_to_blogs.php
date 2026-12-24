<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $this->renamePage('insights', 'blogs');
        $this->renameSettings('insights_', 'blogs_');
        $this->replaceUrlPrefix('insights', 'blogs');
    }

    public function down(): void
    {
        $this->renamePage('blogs', 'insights');
        $this->renameSettings('blogs_', 'insights_');
        $this->replaceUrlPrefix('blogs', 'insights');
    }

    private function renamePage(string $from, string $to): void
    {
        if (! DB::table('pages')->where('slug', $to)->exists()) {
            DB::table('pages')->where('slug', $from)->update(['slug' => $to]);
        }
    }

    private function renameSettings(string $fromPrefix, string $toPrefix): void
    {
        foreach (DB::table('settings')->where('key', 'like', $fromPrefix.'%')->get(['id', 'key']) as $setting) {
            $target = $toPrefix.substr($setting->key, strlen($fromPrefix));
            if (! DB::table('settings')->where('key', $target)->exists()) {
                DB::table('settings')->where('id', $setting->id)->update(['key' => $target]);
            } else {
                DB::table('settings')->where('id', $setting->id)->delete();
            }
        }
    }

    private function replaceUrlPrefix(string $from, string $to): void
    {
        foreach (['posts', 'pages'] as $table) {
            foreach (DB::table($table)->get(['id', 'content', 'canonical_url']) as $row) {
                $update = [];
                foreach (['content', 'canonical_url'] as $column) {
                    if ($row->$column !== null) {
                        $update[$column] = str_replace('/'.$from.'/', '/'.$to.'/', $row->$column);
                    }
                }
                if ($update !== []) {
                    DB::table($table)->where('id', $row->id)->update($update);
                }
            }
        }

        foreach (DB::table('redirects')->get(['id', 'from_path', 'to_url']) as $redirect) {
            DB::table('redirects')->where('id', $redirect->id)->update([
                'from_path' => str_replace('/'.$from.'/', '/'.$to.'/', $redirect->from_path),
                'to_url' => str_replace('/'.$from.'/', '/'.$to.'/', $redirect->to_url),
            ]);
        }
    }
};
