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
        Schema::create('explore_sections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained()->onDelete('cascade');
            $table->foreignId('cms_page_id')->constrained('cms_pages')->onDelete('cascade');
            $table->text('file')->nullable();
            $table->string('file_type')->nullable();
            $table->string('title')->nullable();
            $table->text('description')->nullable();
            $table->string('quote')->nullable();
            $table->json('buttons')->nullable();
            $table->string('display_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('explore_sections');
    }
};
