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
        Schema::create('testimonial_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('testimonial_section_id')->constrained('testimonial_sections')->onDelete('cascade');
            $table->string('author_name')->nullable();
            $table->string('author_position')->nullable();
            $table->string('image')->nullable();
            $table->text('review')->nullable();
            $table->string('display_order')->default(0);
            $table->boolean('is_active')->default(false);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('testimonial_items');
    }
};
