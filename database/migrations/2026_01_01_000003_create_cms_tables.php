<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $t) {
            $t->id();
            $t->string('group', 40)->default('general');
            $t->string('key', 80)->unique();
            $t->text('value')->nullable();
            $t->timestamps();
        });

        Schema::create('pages', function (Blueprint $t) {
            $t->id();
            $t->string('slug', 60)->unique();
            $t->string('title');
            $t->string('meta_title')->nullable();
            $t->text('meta_description')->nullable();
            $t->boolean('noindex')->default(false);
            $t->timestamps();
        });

        Schema::create('services', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->string('short_title')->nullable();
            $t->string('slug')->unique();
            $t->string('icon', 60)->default('check_circle');
            $t->text('excerpt')->nullable();
            $t->string('badge')->nullable();
            $t->text('description')->nullable();
            $t->text('deliverable')->nullable();
            $t->string('execute_heading')->nullable();
            $t->text('execute_text')->nullable();
            $t->json('highlights')->nullable();
            $t->string('metrics')->nullable();
            $t->string('cta_label')->nullable();
            $t->unsignedInteger('sort_order')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('packages', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('tag')->nullable();
            $t->string('price', 40);
            $t->string('period', 40)->default('/ month');
            $t->text('description')->nullable();
            $t->json('features')->nullable();
            $t->string('cta_label')->default('Get started');
            $t->boolean('is_featured')->default(false);
            $t->string('badge')->nullable();
            $t->unsignedInteger('sort_order')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('faqs', function (Blueprint $t) {
            $t->id();
            $t->string('question');
            $t->text('answer');
            $t->unsignedInteger('sort_order')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('content_items', function (Blueprint $t) {
            $t->id();
            $t->string('type', 40)->index();
            $t->string('title');
            $t->text('body')->nullable();
            $t->string('meta')->nullable();
            $t->unsignedInteger('sort_order')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('posts', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->string('slug')->unique();
            $t->text('excerpt')->nullable();
            $t->longText('content')->nullable();
            $t->string('cover_image')->nullable();
            $t->string('cover_alt')->nullable();
            $t->string('status', 20)->default('draft')->index();
            $t->timestamp('published_at')->nullable();
            $t->string('meta_title')->nullable();
            $t->text('meta_description')->nullable();
            $t->string('focus_keyword')->nullable();
            $t->unsignedTinyInteger('seo_score')->nullable();
            $t->json('seo_report')->nullable();
            $t->unsignedBigInteger('author_id')->nullable();
            $t->timestamps();
        });

        Schema::create('inquiries', function (Blueprint $t) {
            $t->id();
            $t->string('website');
            $t->string('email');
            $t->string('service')->nullable();
            $t->text('message')->nullable();
            $t->string('status', 20)->default('new')->index();
            $t->string('ip', 45)->nullable();
            $t->timestamps();
        });

        Schema::create('seo_audits', function (Blueprint $t) {
            $t->id();
            $t->unsignedTinyInteger('score');
            $t->json('results');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['seo_audits', 'inquiries', 'posts', 'content_items', 'faqs', 'packages', 'services', 'pages', 'settings'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
