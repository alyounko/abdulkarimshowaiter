<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('archive_gallery_items', function (Blueprint $table): void {
            $table->id();
            $table->string('collection', 32);
            $table->string('slug', 128)->unique();
            $table->string('label');
            $table->string('image_path');
            $table->string('webp_path');
            $table->unsignedInteger('sort_order');
            $table->timestamps();

            $table->index(['collection', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('archive_gallery_items');
    }
};
