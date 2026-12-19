<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->string('canonical_url', 500)->nullable()->after('focus_keyword');
            $table->boolean('noindex')->default(false)->after('canonical_url');
        });

        Schema::table('pages', function (Blueprint $table) {
            $table->string('canonical_url', 500)->nullable()->after('meta_description');
            $table->string('og_image', 500)->nullable()->after('canonical_url');
        });
    }

    public function down(): void
    {
        Schema::table('posts', function (Blueprint $table) {
            $table->dropColumn(['canonical_url', 'noindex']);
        });
        Schema::table('pages', function (Blueprint $table) {
            $table->dropColumn(['canonical_url', 'og_image']);
        });
    }
};
