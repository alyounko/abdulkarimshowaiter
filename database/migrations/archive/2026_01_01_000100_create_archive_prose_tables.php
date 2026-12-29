<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('archive_articles', function (Blueprint $table): void {
            $table->id();
            $table->string('slug', 160)->unique();
            $table->string('title');
            $table->longText('body_html');
            $table->longText('plain_text');
            $table->text('excerpt');
            $table->longText('normalized_search_text');
            $table->text('author_signature')->nullable();
            $table->unsignedSmallInteger('sort_order')->index();
            $table->timestamp('published_at')->nullable()->index();
            $table->json('legacy_slugs');
            $table->timestamps();
        });

        Schema::create('archive_editorial_essays', function (Blueprint $table): void {
            $table->id();
            $table->string('slug', 160)->unique();
            $table->string('title');
            $table->string('contextual_hub', 64)->index();
            $table->longText('body_html');
            $table->longText('plain_text');
            $table->text('excerpt');
            $table->longText('normalized_search_text');
            $table->timestamp('published_at')->nullable()->index();
            $table->json('legacy_slugs');
            $table->timestamps();
        });

        Schema::create('archive_poetry_letters', function (Blueprint $table): void {
            $table->id();
            $table->string('slug', 64)->unique();
            $table->string('letter_name', 64);
            $table->string('title');
            $table->longText('body_html');
            $table->longText('plain_text');
            $table->longText('normalized_search_text');
            $table->unsignedSmallInteger('sort_order')->index();
            $table->json('legacy_slugs');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('archive_poetry_letters');
        Schema::dropIfExists('archive_editorial_essays');
        Schema::dropIfExists('archive_articles');
    }
};
