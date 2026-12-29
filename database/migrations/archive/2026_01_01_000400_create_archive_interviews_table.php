<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('archive_interviews', function (Blueprint $table): void {
            $table->id();
            $table->string('youtube_id', 16)->unique();
            $table->string('title');
            $table->text('description');
            $table->unsignedInteger('start_seconds')->nullable();
            $table->unsignedSmallInteger('sort_order')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('archive_interviews');
    }
};
