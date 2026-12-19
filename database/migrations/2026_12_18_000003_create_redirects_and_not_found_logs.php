<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('redirects', function (Blueprint $t) {
            $t->id();
            $t->string('from_path', 255)->unique();
            $t->string('to_url', 500);
            $t->unsignedSmallInteger('status_code')->default(301);
            $t->unsignedInteger('hits')->default(0);
            $t->boolean('is_active')->default(true);
            $t->string('note')->nullable();
            $t->timestamps();
        });

        Schema::create('not_found_logs', function (Blueprint $t) {
            $t->id();
            $t->string('path', 255)->unique();
            $t->unsignedInteger('hits')->default(1);
            $t->string('referrer', 500)->nullable();
            $t->timestamp('last_seen_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('not_found_logs');
        Schema::dropIfExists('redirects');
    }
};
