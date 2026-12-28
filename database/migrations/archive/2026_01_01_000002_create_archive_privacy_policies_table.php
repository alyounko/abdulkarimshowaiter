<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('archive_privacy_policies', function (Blueprint $table): void {
            $table->id();
            $table->string('key', 64)->unique();
            $table->string('title');
            $table->string('subtitle');
            $table->string('description');
            $table->longText('body_html');
            $table->longText('plain_text');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('archive_privacy_policies');
    }
};
