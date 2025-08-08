<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('real_story_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('real_stories_id')->constrained('real_stories')->onDelete('cascade');
            $table->json('file')->nullable();
            $table->string('file_url')->nullable();
            $table->string('story_title')->nullable();
            $table->string('story_description')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('real_story_items');
    }
};
