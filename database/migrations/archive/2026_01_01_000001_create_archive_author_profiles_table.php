<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('archive_author_profiles', function (Blueprint $table): void {
            $table->id();
            $table->string('key', 64)->unique();
            $table->string('full_name');
            $table->string('hero_title');
            $table->string('hero_subtitle');
            $table->string('birth_date', 64);
            $table->string('social_status');
            $table->json('biography_paragraphs');
            $table->string('portrait_fallback_path');
            $table->string('portrait_webp_path');
            $table->string('portrait_alt');
            $table->json('curated_quotes');
            $table->json('career_stats');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('archive_author_profiles');
    }
};
