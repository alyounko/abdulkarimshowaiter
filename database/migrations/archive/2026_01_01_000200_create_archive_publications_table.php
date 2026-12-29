<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('archive_publications', function (Blueprint $table): void {
            $table->id();
            $table->string('slug', 120)->unique();
            $table->string('type', 16);
            $table->string('title');
            $table->string('cover_path');
            $table->string('cover_webp_path');
            $table->unsignedInteger('cover_width');
            $table->unsignedInteger('cover_height');
            $table->boolean('is_landscape_cover')->default(false);
            $table->string('pdf_path');
            $table->unsignedBigInteger('pdf_size_bytes');
            $table->string('legacy_pdf_path', 255)->nullable()->index();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['type', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('archive_publications');
    }
};
